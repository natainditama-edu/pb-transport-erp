<?php

namespace App\Services;

use CodeIgniter\I18n\Time;
use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DomainException;

class FleetService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public static function normalizeFuelLevel(string $raw): string
    {
        $val = strtoupper(trim($raw));
        return match ($val) {
            'EMPTY', 'E'            => 'EMPTY',
            'QUARTER', '1/4'        => 'QUARTER',
            'HALF', '1/2'           => 'HALF',
            'THREE_QUARTERS', '3/4' => 'THREE_QUARTERS',
            default                 => 'FULL',
        };
    }

    /**
     * Issue an SPK Jalan with a single unified operational allowance, record departure inspection,
     * and mark vehicle IN_TRIP.
     *
     * @param array<string, mixed> $input
     */
    public function issueDispatch(array $input, int $actorUserId): int
    {
        $orderId       = (int) ($input['rental_order_id'] ?? 0);
        $vehicleId     = (int) ($input['vehicle_id'] ?? 0);
        $driverId      = ! empty($input['driver_id']) ? (int) $input['driver_id'] : null;
        $allowance     = max(0.0, (float) ($input['operational_allowance'] ?? 0));
        $departureKm   = max(0, (int) ($input['departure_odometer'] ?? 0));
        $fuelLevel     = self::normalizeFuelLevel((string) ($input['fuel_level'] ?? 'FULL'));
        $notes         = trim((string) ($input['notes'] ?? ''));

        $order = $this->db->table('rental_orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order) {
            throw new DomainException(lang('App.sales.err_order_not_found'));
        }
        if (! in_array($order['status'], ['CONFIRMED', 'IN_TRIP'], true)) {
            throw new DomainException(lang('App.fleet.err_dp_not_verified'));
        }

        $vehicle = $this->db->table('vehicles')->where('id', $vehicleId)->get()->getRowArray();
        if (! $vehicle) {
            throw new DomainException(lang('App.fleet.err_invalid_vehicle'));
        }
        if ($vehicle['status'] === 'MAINTENANCE') {
            throw new DomainException(lang('App.fleet.err_veh_in_maint'));
        }

        if ($order['service_type'] === 'WITH_DRIVER' && ! $driverId) {
            throw new DomainException(lang('App.fleet.err_driver_required'));
        }

        $drvRow = null;
        if ($driverId) {
            $drvRow = $this->db->table('drivers')
                ->where('id', $driverId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();
            if (! $drvRow || $drvRow['status'] === 'INACTIVE') {
                throw new DomainException(lang('App.fleet.err_driver_inactive'));
            }
        }

        if ($departureKm < (int) $vehicle['current_odometer']) {
            $departureKm = (int) $vehicle['current_odometer'];
        }

        $this->db->transBegin();

        try {
            $spkNumber = (new RentalService($this->db))->nextDocumentNumber('trip_dispatches', 'dispatch_number', 'SPK');
            $now       = Time::now()->format('Y-m-d H:i:s');

            $this->db->table('trip_dispatches')->insert([
                'dispatch_number'       => $spkNumber,
                'rental_order_id'       => $orderId,
                'vehicle_id'            => $vehicleId,
                'driver_id'             => $driverId,
                'departure_datetime'    => $now,
                'return_datetime'       => null,
                'operational_allowance' => $allowance,
                'status'                => 'ISSUED',
                'notes'                 => $notes ?: null,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
            $dispatchId = (int) $this->db->insertID();

            $this->db->table('vehicle_checklists')->insert([
                'trip_dispatch_id'     => $dispatchId,
                'checklist_type'       => 'DEPARTURE',
                'fuel_level'           => $fuelLevel,
                'odometer_reading'     => $departureKm,
                'body_condition_notes' => trim((string) ($input['body_condition_notes'] ?? 'Bodi bersih, kelengkapan ban cadangan dan STNK lengkap.')),
                'inspector_user_id'    => $actorUserId,
                'inspected_at'         => $now,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);

            $this->db->table('vehicles')->where('id', $vehicleId)->update([
                'status'           => 'IN_TRIP',
                'current_odometer' => $departureKm,
                'updated_at'       => $now,
            ]);

            if ($driverId) {
                $this->db->table('drivers')->where('id', $driverId)->update([
                    'status'     => 'ASSIGNED',
                    'updated_at' => $now,
                ]);
            }

            $oldOrderStatus = $order['status'];
            $this->db->table('rental_orders')->where('id', $orderId)->update([
                'status'     => 'IN_TRIP',
                'updated_at' => $now,
            ]);

            if ($allowance > 0) {
                (new AccountingService($this->db))->recordDispatchCashAdvance(
                    $dispatchId,
                    $spkNumber,
                    (string) ($drvRow['full_name'] ?? 'Garage Dispatch'),
                    $allowance,
                    $actorUserId
                );
            }

            ActivityLogModel::record(
                'ISSUE_SPK_DEPARTURE',
                'trip_dispatches',
                $dispatchId,
                ['order_status' => $oldOrderStatus],
                [
                    'dispatch_number'       => $spkNumber,
                    'status'                => 'ISSUED',
                    'vehicle_id'            => $vehicleId,
                    'driver_id'             => $driverId,
                    'operational_allowance' => $allowance,
                ],
                $actorUserId
            );

            $this->db->transCommit();
            return $dispatchId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Record return inspection, append immutable odometer log, and trigger 5.000 KM maintenance if due.
     *
     * @param array<string, mixed> $input
     * @return array{maintenance_triggered: bool, km_since_service: int, rental_order_id: int}
     */
    public function completeReturn(array $input, int $actorUserId): array
    {
        $dispatchId = (int) ($input['trip_dispatch_id'] ?? 0);
        $dispatch   = $this->db->table('trip_dispatches')->where('id', $dispatchId)->get()->getRowArray();
        if (! $dispatch) {
            throw new DomainException(lang('App.fleet.err_spk_not_found'));
        }
        if ($dispatch['status'] === 'COMPLETED') {
            throw new DomainException(lang('App.fleet.err_spk_completed'));
        }

        $vehicleId = (int) $dispatch['vehicle_id'];
        $vehicle   = $this->db->table('vehicles')->where('id', $vehicleId)->get()->getRowArray();
        if (! $vehicle) {
            throw new DomainException(lang('App.fleet.err_invalid_vehicle'));
        }

        $depChecklist = $this->db->table('vehicle_checklists')
            ->where('trip_dispatch_id', $dispatchId)
            ->where('checklist_type', 'DEPARTURE')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        $previousKm = (int) ($depChecklist['odometer_reading'] ?? $vehicle['current_odometer']);
        $returnKm   = (int) ($input['return_odometer'] ?? 0);
        if ($returnKm < $previousKm) {
            throw new DomainException(lang('App.fleet.err_ret_km_lower', [$returnKm, $previousKm]));
        }

        $tripKm     = $returnKm - $previousKm;
        $fuelLevel  = self::normalizeFuelLevel((string) ($input['fuel_level'] ?? 'FULL'));
        $bodyNotes  = trim((string) ($input['body_condition'] ?? $input['body_condition_notes'] ?? 'Kondisi bodi dan interior baik.'));
        $extraNotes = trim((string) ($input['return_notes'] ?? ''));

        $this->db->transBegin();

        try {
            $now = Time::now()->format('Y-m-d H:i:s');

            $this->db->table('trip_dispatches')->where('id', $dispatchId)->update([
                'return_datetime' => $now,
                'status'          => 'COMPLETED',
                'notes'           => trim(($dispatch['notes'] ?? '') . ($extraNotes !== '' ? ' | Kembali: ' . $extraNotes : '')) ?: null,
                'updated_at'      => $now,
            ]);

            $this->db->table('vehicle_checklists')->insert([
                'trip_dispatch_id'     => $dispatchId,
                'checklist_type'       => 'RETURN',
                'fuel_level'           => $fuelLevel,
                'odometer_reading'     => $returnKm,
                'body_condition_notes' => $bodyNotes,
                'inspector_user_id'    => $actorUserId,
                'inspected_at'         => $now,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);

            $this->db->table('odometer_logs')->insert([
                'vehicle_id'        => $vehicleId,
                'trip_dispatch_id'  => $dispatchId,
                'previous_km'       => $previousKm,
                'current_km'        => $returnKm,
                'trip_km'           => $tripKm,
                'logged_at'         => $now,
                'logged_by_user_id' => $actorUserId,
                'created_at'        => $now,
            ]);
            $odoLogId = (int) $this->db->insertID();

            $kmSinceService       = $returnKm - (int) $vehicle['last_service_km'];
            $intervalKm           = (int) ($vehicle['service_interval_km'] ?: 5000);
            $maintenanceTriggered = false;

            if ($vehicle['ownership_status'] === 'INTERNAL' && $kmSinceService >= $intervalKm) {
                $maintenanceTriggered = true;
                $this->db->table('maintenance_logs')->insert([
                    'vehicle_id'      => $vehicleId,
                    'odometer_log_id' => $odoLogId,
                    'service_date'    => Time::now()->format('Y-m-d'),
                    'service_type'    => 'ROUTINE_5000KM',
                    'km_at_service'   => $returnKm,
                    'workshop_name'   => 'Auto2000 Denpasar',
                    'service_cost'    => 850000.00,
                    'description'     => "Servis berkala otomatis kelipatan 5.000 KM (akumulasi {$kmSinceService} KM pasca-servis terakhir).",
                    'status'          => 'SCHEDULED',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $maintId = (int) $this->db->insertID();

                $this->db->table('vehicles')->where('id', $vehicleId)->update([
                    'current_odometer' => $returnKm,
                    'status'           => 'MAINTENANCE',
                    'updated_at'       => $now,
                ]);

                ActivityLogModel::record('AUTO_SCHEDULE_MAINTENANCE', 'maintenance_logs', $maintId, null, [
                    'vehicle_id'       => $vehicleId,
                    'km_at_service'    => $returnKm,
                    'km_since_service' => $kmSinceService,
                ], $actorUserId);
            } else {
                $this->db->table('vehicles')->where('id', $vehicleId)->update([
                    'current_odometer' => $returnKm,
                    'status'           => 'AVAILABLE',
                    'updated_at'       => $now,
                ]);
            }

            if (! empty($dispatch['driver_id'])) {
                // Only transition back to AVAILABLE if the driver was not marked INACTIVE
                $this->db->table('drivers')
                    ->where('id', (int) $dispatch['driver_id'])
                    ->where('status !=', 'INACTIVE')
                    ->update([
                        'status'     => 'AVAILABLE',
                        'updated_at' => $now,
                    ]);
            }

            $rentalOrderId  = (int) $dispatch['rental_order_id'];
            $openDispatches = $this->db->table('trip_dispatches')
                ->where('rental_order_id', $rentalOrderId)
                ->where('status', 'ISSUED')
                ->countAllResults();

            if ($openDispatches === 0) {
                $paidInv = $this->db->table('invoices')
                    ->where('rental_order_id', $rentalOrderId)
                    ->where('status', 'PAID')
                    ->countAllResults();

                // Close directly only when a Paid invoice already exists; otherwise set Returned so final invoice can be posted
                $nextStatus = $paidInv > 0 ? 'CLOSED' : 'RETURNED';

                $this->db->table('rental_orders')->where('id', $rentalOrderId)->update([
                    'status'     => $nextStatus,
                    'updated_at' => $now,
                ]);
            }

            ActivityLogModel::record(
                'RETURN_TRIP',
                'trip_dispatches',
                $dispatchId,
                ['status' => 'ISSUED', 'previous_km' => $previousKm],
                ['status' => 'COMPLETED', 'return_km' => $returnKm, 'trip_km' => $tripKm],
                $actorUserId
            );

            $this->db->transCommit();

            return [
                'maintenance_triggered' => $maintenanceTriggered,
                'km_since_service'      => $kmSinceService,
                'rental_order_id'       => $rentalOrderId,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function completeMaintenance(int $maintId, float $cost, string $workshop, int $actorUserId): void
    {
        $log = $this->db->table('maintenance_logs')->where('id', $maintId)->get()->getRowArray();
        if (! $log) {
            throw new DomainException(lang('App.fleet.err_maint_not_found'));
        }
        if ($log['status'] === 'COMPLETED') {
            throw new DomainException(lang('App.fleet.err_maint_completed'));
        }

        $this->db->transBegin();

        try {
            $now           = Time::now()->format('Y-m-d H:i:s');
            $finalCost     = $cost > 0 ? $cost : (float) $log['service_cost'];
            $finalWorkshop = trim($workshop) !== '' ? trim($workshop) : (string) $log['workshop_name'];

            $this->db->table('maintenance_logs')->where('id', $maintId)->update([
                'status'        => 'COMPLETED',
                'service_cost'  => $finalCost,
                'workshop_name' => $finalWorkshop,
                'updated_at'    => $now,
            ]);

            $vehicleUpdate = [
                'status'     => 'AVAILABLE',
                'updated_at' => $now,
            ];
            if ($log['service_type'] === 'ROUTINE_5000KM') {
                $vehicleUpdate['last_service_km'] = (int) $log['km_at_service'];
            }
            $this->db->table('vehicles')->where('id', (int) $log['vehicle_id'])->update($vehicleUpdate);

            if ($finalCost > 0) {
                $vehRow = $this->db->table('vehicles')->where('id', (int) $log['vehicle_id'])->get()->getRowArray();
                (new AccountingService($this->db))->recordMaintenanceExpense(
                    $maintId,
                    (string) ($vehRow['police_number'] ?? 'UNIT'),
                    $finalWorkshop,
                    $finalCost,
                    $actorUserId
                );
            }

            ActivityLogModel::record(
                'COMPLETE_MAINTENANCE',
                'maintenance_logs',
                $maintId,
                ['status' => $log['status']],
                ['status' => 'COMPLETED', 'service_cost' => $finalCost],
                $actorUserId
            );

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Manually schedule a service or repair ticket from the maintenance screen.
     *
     * @param array<string, mixed> $input
     */
    public function scheduleManualMaintenance(array $input, int $actorUserId): int
    {
        $vehicleId = (int) ($input['vehicle_id'] ?? 0);
        $vehicle   = $this->db->table('vehicles')->where('id', $vehicleId)->get()->getRowArray();
        if (! $vehicle) {
            throw new DomainException(lang('App.fleet.err_invalid_vehicle'));
        }

        $serviceType = in_array($input['service_type'] ?? '', ['ROUTINE_5000KM', 'REPAIR', 'TIRE_REPLACEMENT'], true)
            ? (string) $input['service_type']
            : 'ROUTINE_5000KM';

        $now = Time::now()->format('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $this->db->table('maintenance_logs')->insert([
                'vehicle_id'      => $vehicleId,
                'odometer_log_id' => null,
                'service_date'    => (string) ($input['service_date'] ?? Time::now()->format('Y-m-d')),
                'service_type'    => $serviceType,
                'km_at_service'   => (int) $vehicle['current_odometer'],
                'workshop_name'   => trim((string) ($input['workshop_name'] ?? 'Auto2000 Denpasar')) ?: 'Auto2000 Denpasar',
                'service_cost'    => max(0.0, (float) ($input['service_cost'] ?? 0)),
                'description'     => trim((string) ($input['description'] ?? 'Pemeriksaan rutin dan penggantian oli berkala.')),
                'status'          => 'SCHEDULED',
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $id = (int) $this->db->insertID();

            $this->db->table('vehicles')->where('id', $vehicleId)->update([
                'status'     => 'MAINTENANCE',
                'updated_at' => $now,
            ]);

            ActivityLogModel::record('SCHEDULE_MAINTENANCE', 'maintenance_logs', $id, null, [
                'vehicle_id'   => $vehicleId,
                'service_type' => $serviceType,
            ], $actorUserId);

            $this->db->transCommit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
