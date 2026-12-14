<?php

namespace App\Models;

use CodeIgniter\Model;

class VehicleModel extends Model
{
    protected $table          = 'vehicles';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'category_id',
        'police_number',
        'brand',
        'model',
        'year',
        'transmission',
        'fuel_type',
        'ownership_status',
        'current_odometer',
        'last_service_km',
        'service_interval_km',
        'status',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllWithCategory(): array
    {
        return $this->select('vehicles.*, vehicle_categories.category_name')
            ->join('vehicle_categories', 'vehicle_categories.id = vehicles.category_id')
            ->orderBy('vehicles.ownership_status', 'ASC')
            ->orderBy('vehicles.id', 'ASC')
            ->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listInternalActive(?int $categoryId = null): array
    {
        $builder = $this->select('vehicles.*, vehicle_categories.category_name, vehicle_categories.seat_capacity, vehicle_categories.base_hourly_rate')
            ->join('vehicle_categories', 'vehicle_categories.id = vehicles.category_id')
            ->where('vehicles.ownership_status', 'INTERNAL')
            ->orderBy('vehicles.id', 'ASC');

        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('vehicles.category_id', $categoryId);
        }

        return $builder->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDispatchable(): array
    {
        return $this->whereIn('status', ['AVAILABLE', 'RESERVED'])
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Query the v_fleet_realtime_status SQL view defined in pb_transport_erp_schema.sql.
     *
     * @return list<array<string, mixed>>
     */
    public function getRealtimeFleetStatus(): array
    {
        return $this->db->table('v_fleet_realtime_status')->get()->getResultArray();
    }

    /**
     * Query the v_upcoming_maintenance_alert SQL view defined in pb_transport_erp_schema.sql.
     *
     * @return list<array<string, mixed>>
     */
    public function getUpcomingMaintenanceAlerts(): array
    {
        return $this->db->table('v_upcoming_maintenance_alert')
            ->orderBy('km_accumulated', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function countUpcomingMaintenanceAlerts(): int
    {
        return $this->db->table('v_upcoming_maintenance_alert')->countAllResults();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchKeyword(string $keyword, int $limit = 10): array
    {
        return $this->select('vehicles.*, vehicle_categories.category_name')
            ->join('vehicle_categories', 'vehicle_categories.id = vehicles.category_id')
            ->groupStart()
                ->like('vehicles.police_number', $keyword)
                ->orLike('vehicles.brand', $keyword)
                ->orLike('vehicles.model', $keyword)
            ->groupEnd()
            ->orderBy('vehicles.id', 'ASC')
            ->findAll($limit);
    }

    public function createInternalVehicle(array $data): array
    {
        $plate = strtoupper(trim((string) ($data['police_number'] ?? '')));
        $transmission = strtoupper(trim((string) ($data['transmission'] ?? 'MANUAL')));
        $fuel = strtoupper(trim((string) ($data['fuel_type'] ?? 'GASOLINE')));
        if ($fuel === 'SOLAR') {
            $fuel = 'DIESEL';
        }
        $odo = max(0, (int) ($data['current_odometer'] ?? 0));

        $payload = [
            'category_id'         => (int) ($data['category_id'] ?? 1),
            'police_number'       => $plate,
            'brand'               => trim((string) ($data['brand'] ?? '')),
            'model'               => trim((string) ($data['model'] ?? '')),
            'year'                => (int) ($data['year'] ?? date('Y')),
            'transmission'        => in_array($transmission, ['MANUAL', 'AUTOMATIC'], true) ? $transmission : 'MANUAL',
            'fuel_type'           => in_array($fuel, ['GASOLINE', 'DIESEL'], true) ? $fuel : 'GASOLINE',
            'ownership_status'    => 'INTERNAL',
            'current_odometer'    => $odo,
            'last_service_km'     => $odo,
            'service_interval_km' => 5000,
            'status'              => 'AVAILABLE',
        ];

        $id = (int) $this->insert($payload, true);
        return ['id' => $id, 'police_number' => $plate];
    }

    public function updateVehicleData(int $id, array $data, array $existing): array
    {
        $transmission = strtoupper(trim((string) ($data['transmission'] ?? $existing['transmission'])));
        $status       = strtoupper(trim((string) ($data['status'] ?? $existing['status'])));
        $plate        = strtoupper(trim((string) ($data['police_number'] ?? $existing['police_number'])));

        $update = [
            'police_number' => $plate,
            'brand'         => trim((string) ($data['brand'] ?? $existing['brand'])),
            'model'         => trim((string) ($data['model'] ?? $existing['model'])),
            'category_id'   => (int) ($data['category_id'] ?? $existing['category_id']),
            'year'          => (int) ($data['year'] ?? $existing['year']),
            'transmission'  => in_array($transmission, ['MANUAL', 'AUTOMATIC'], true) ? $transmission : $existing['transmission'],
            'status'        => in_array($status, ['AVAILABLE', 'RESERVED', 'IN_TRIP', 'MAINTENANCE'], true) ? $status : $existing['status'],
        ];

        $this->update($id, $update);
        return $update;
    }
}
