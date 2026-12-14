<?php

namespace App\Models;

use CodeIgniter\Model;

class OdometerLogModel extends Model
{
    protected $table         = 'odometer_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'vehicle_id',
        'trip_dispatch_id',
        'previous_km',
        'current_km',
        'trip_km',
        'logged_at',
        'logged_by_user_id',
        'created_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllWithRelations(): array
    {
        return $this->select('odometer_logs.*, vehicles.police_number, vehicles.brand, vehicles.model, trip_dispatches.dispatch_number, users.full_name as recorder_name')
            ->join('vehicles', 'vehicles.id = odometer_logs.vehicle_id')
            ->join('trip_dispatches', 'trip_dispatches.id = odometer_logs.trip_dispatch_id')
            ->join('users', 'users.id = odometer_logs.logged_by_user_id')
            ->orderBy('odometer_logs.id', 'DESC')
            ->findAll();
    }
}
