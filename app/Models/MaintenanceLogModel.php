<?php

namespace App\Models;

use CodeIgniter\Model;

class MaintenanceLogModel extends Model
{
    protected $table         = 'maintenance_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'vehicle_id',
        'odometer_log_id',
        'service_date',
        'service_type',
        'km_at_service',
        'workshop_name',
        'service_cost',
        'description',
        'status',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllWithVehicle(): array
    {
        return $this->select('maintenance_logs.*, vehicles.police_number, vehicles.brand, vehicles.model')
            ->join('vehicles', 'vehicles.id = maintenance_logs.vehicle_id')
            ->orderBy('maintenance_logs.id', 'DESC')
            ->findAll();
    }
}
