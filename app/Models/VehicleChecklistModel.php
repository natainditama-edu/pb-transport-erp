<?php

namespace App\Models;

use CodeIgniter\Model;

class VehicleChecklistModel extends Model
{
    protected $table         = 'vehicle_checklists';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'trip_dispatch_id',
        'checklist_type',
        'fuel_level',
        'odometer_reading',
        'body_condition_notes',
        'body_damage_photos',
        'inspector_user_id',
        'inspected_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listForDispatch(int $dispatchId): array
    {
        return $this->select('vehicle_checklists.*, users.full_name as inspector_name')
            ->join('users', 'users.id = vehicle_checklists.inspector_user_id')
            ->where('vehicle_checklists.trip_dispatch_id', $dispatchId)
            ->orderBy('vehicle_checklists.id', 'ASC')
            ->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDepartureChecklist(int $dispatchId): ?array
    {
        return $this->where('trip_dispatch_id', $dispatchId)
            ->where('checklist_type', 'DEPARTURE')
            ->orderBy('id', 'ASC')
            ->first();
    }
}
