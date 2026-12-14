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
        'base_daily_rate',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllOrdered(): array
    {
        return $this->orderBy('id', 'ASC')->findAll();
    }
}
