<?php

namespace App\Models;

use CodeIgniter\Model;

class VehicleCategoryModel extends Model
{
    protected $table         = 'vehicle_categories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'category_name',
        'seat_capacity',
        'base_hourly_rate',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllOrdered(): array
    {
        return $this->orderBy('id', 'ASC')->findAll();
    }

    /**
     * List categories with internal active vehicle counts for the Fleet Categories screen.
     *
     * @return list<array<string, mixed>>
     */
    public function listAllWithVehicleCounts(): array
    {
        $sql = "SELECT vc.*,
                    COUNT(CASE WHEN v.ownership_status = 'INTERNAL' AND v.deleted_at IS NULL THEN v.id END) AS internal_unit_count,
                    COUNT(CASE WHEN v.ownership_status = 'INTERNAL' AND v.deleted_at IS NULL AND v.status = 'AVAILABLE' THEN v.id END) AS available_unit_count
                FROM vehicle_categories vc
                LEFT JOIN vehicles v ON v.category_id = vc.id
                GROUP BY vc.id, vc.category_name, vc.seat_capacity, vc.base_hourly_rate, vc.created_at, vc.updated_at
                ORDER BY vc.id ASC";

        return $this->db->query($sql)->getResultArray();
    }

    /**
     * @param array<string, mixed> $data
     * @return array{id: int, category_name: string}
     */
    public function createCategory(array $data): array
    {
        $name = trim((string) ($data['category_name'] ?? ''));
        $payload = [
            'category_name'    => $name,
            'seat_capacity'    => max(1, (int) ($data['seat_capacity'] ?? 7)),
            'base_hourly_rate' => max(0.0, (float) ($data['base_hourly_rate'] ?? 0)),
        ];

        $id = (int) $this->insert($payload, true);
        return ['id' => $id, 'category_name' => $name];
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $existing
     * @return array<string, mixed>
     */
    public function updateCategoryData(int $id, array $data, array $existing): array
    {
        $update = [
            'category_name'    => trim((string) ($data['category_name'] ?? $existing['category_name'])),
            'seat_capacity'    => max(1, (int) ($data['seat_capacity'] ?? $existing['seat_capacity'])),
            'base_hourly_rate' => max(0.0, (float) ($data['base_hourly_rate'] ?? $existing['base_hourly_rate'])),
        ];

        $this->update($id, $update);
        return $update;
    }
}
