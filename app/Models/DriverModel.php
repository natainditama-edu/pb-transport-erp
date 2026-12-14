<?php

namespace App\Models;

use CodeIgniter\Model;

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
        'full_name',
        'phone_number',
        'sim_number',
        'sim_expiry_date',
        'status',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllActive(): array
    {
        return $this->orderBy('id', 'ASC')->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAvailable(): array
    {
        return $this->where('status', 'AVAILABLE')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * @return array{available: int, total: int}
     */
    public function getAvailabilityCounts(): array
    {
        $all = $this->findAll();
        $available = 0;
        foreach ($all as $d) {
            if (($d['status'] ?? '') === 'AVAILABLE') {
                $available++;
            }
        }

        return [
            'available' => $available,
            'total'     => count($all),
        ];
    }

    public function registerDriver(array $data): array
    {
        $seq  = $this->withDeleted()->countAllResults() + 1;
        $code = sprintf('DRV-%03d', $seq);

        $payload = [
            'user_id'         => null,
            'driver_code'     => $code,
            'full_name'       => trim((string) ($data['full_name'] ?? '')),
            'phone_number'    => trim((string) ($data['phone_number'] ?? '')),
            'sim_number'      => trim((string) ($data['sim_number'] ?? '')),
            'sim_expiry_date' => (string) ($data['sim_expiry_date'] ?? ''),
            'status'          => 'AVAILABLE',
        ];

        $id = (int) $this->insert($payload, true);
        return ['id' => $id, 'driver_code' => $code];
    }

    public function updateDriverData(int $id, array $data, array $existing): array
    {
        $status = strtoupper(trim((string) ($data['status'] ?? $existing['status'])));

        $update = [
            'full_name'       => trim((string) ($data['full_name'] ?? $existing['full_name'])),
            'phone_number'    => trim((string) ($data['phone_number'] ?? $existing['phone_number'])),
            'sim_number'      => trim((string) ($data['sim_number'] ?? $existing['sim_number'])),
            'sim_expiry_date' => (string) ($data['sim_expiry_date'] ?? $existing['sim_expiry_date']),
            'status'          => in_array($status, ['AVAILABLE', 'ASSIGNED', 'OFF_DUTY'], true) ? $status : $existing['status'],
        ];

        $this->update($id, $update);
        return $update;
    }
}
