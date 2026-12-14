<?php

namespace App\Models;

use CodeIgniter\Model;
use DomainException;

class DriverModel extends Model
{
    protected $table          = 'drivers';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'user_id',
        'driver_code',
        'driver_type',
        'full_name',
        'phone_number',
        'sim_number',
        'status',
    ];

    /**
     * List drivers filtered by employment category or active/inactive status.
     *
     * @return list<array<string, mixed>>
     */
    public function listFiltered(string $filter = ''): array
    {
        $builder = $this->orderBy('id', 'ASC');
        $clean   = strtoupper(trim($filter));

        if ($clean === 'PERMANENT' || $clean === 'FREELANCE') {
            $builder->where('driver_type', $clean)->where('status !=', 'INACTIVE');
        } elseif ($clean === 'INACTIVE') {
            $builder->where('status', 'INACTIVE');
        } elseif ($clean === 'ACTIVE') {
            $builder->where('status !=', 'INACTIVE');
        }

        return $builder->findAll();
    }

    /**
     * Return only active drivers ready for trip dispatch.
     *
     * @return list<array<string, mixed>>
     */
    public function listAvailable(): array
    {
        return $this->where('status', 'AVAILABLE')
            ->orderBy('driver_type', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Exclude INACTIVE (former) drivers from operational readiness denominators.
     *
     * @return array{available: int, total: int, permanent: int, freelance: int, inactive: int}
     */
    public function getAvailabilityCounts(): array
    {
        $all = $this->findAll();
        $available = $activeTotal = $permanent = $freelance = $inactive = 0;

        foreach ($all as $d) {
            $st   = (string) ($d['status'] ?? '');
            $type = (string) ($d['driver_type'] ?? 'PERMANENT');
            if ($st === 'INACTIVE') {
                $inactive++;
                continue;
            }
            $activeTotal++;
            if ($st === 'AVAILABLE') {
                $available++;
            }
            if ($type === 'FREELANCE') {
                $freelance++;
            } else {
                $permanent++;
            }
        }

        return [
            'available' => $available,
            'total'     => $activeTotal,
            'permanent' => $permanent,
            'freelance' => $freelance,
            'inactive'  => $inactive,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array{id: int, driver_code: string}
     */
    public function registerDriver(array $data): array
    {
        $seq  = $this->withDeleted()->countAllResults() + 1;
        $code = sprintf('DRV-%03d', $seq);
        $type = strtoupper(trim((string) ($data['driver_type'] ?? 'PERMANENT')));
        if (! in_array($type, ['PERMANENT', 'FREELANCE'], true)) {
            $type = 'PERMANENT';
        }

        $payload = [
            'user_id'      => null,
            'driver_code'  => $code,
            'driver_type'  => $type,
            'full_name'    => trim((string) ($data['full_name'] ?? '')),
            'phone_number' => trim((string) ($data['phone_number'] ?? '')),
            'sim_number'   => trim((string) ($data['sim_number'] ?? '')),
            'status'       => 'AVAILABLE',
        ];

        $id = (int) $this->insert($payload, true);
        return ['id' => $id, 'driver_code' => $code];
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $existing
     * @return array<string, mixed>
     */
    public function updateDriverData(int $id, array $data, array $existing): array
    {
        $status = strtoupper(trim((string) ($data['status'] ?? $existing['status'])));
        if (! in_array($status, ['AVAILABLE', 'ASSIGNED', 'OFF_DUTY', 'INACTIVE'], true)) {
            $status = (string) $existing['status'];
        }

        if ($status === 'INACTIVE') {
            $activeTrip = $this->db->table('trip_dispatches')
                ->where('driver_id', $id)
                ->where('status', 'Issued')
                ->countAllResults();
            if ($activeTrip > 0 || $existing['status'] === 'ASSIGNED') {
                throw new DomainException(lang('App.master.err_drv_active_trip'));
            }
        }

        $type = strtoupper(trim((string) ($data['driver_type'] ?? ($existing['driver_type'] ?? 'PERMANENT'))));
        if (! in_array($type, ['PERMANENT', 'FREELANCE'], true)) {
            $type = (string) ($existing['driver_type'] ?? 'PERMANENT');
        }

        $update = [
            'driver_type'  => $type,
            'full_name'    => trim((string) ($data['full_name'] ?? $existing['full_name'])),
            'phone_number' => trim((string) ($data['phone_number'] ?? $existing['phone_number'])),
            'sim_number'   => trim((string) ($data['sim_number'] ?? $existing['sim_number'])),
            'status'       => $status,
        ];

        $this->update($id, $update);
        return $update;
    }
}
