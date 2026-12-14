<?php

namespace App\Models;

use CodeIgniter\Model;

class TripDispatchModel extends Model
{
    protected $table         = 'trip_dispatches';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'dispatch_number',
        'rental_order_id',
        'vehicle_id',
        'driver_id',
        'departure_datetime',
        'return_datetime',
        'operational_allowance',
        'status',
        'notes',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listWithRelations(?string $status = null): array
    {
        $builder = $this->select('trip_dispatches.*, rental_orders.order_number, vehicles.police_number, vehicles.brand, vehicles.model, drivers.full_name as driver_name, drivers.driver_type, drivers.phone_number as driver_phone')
            ->join('rental_orders', 'rental_orders.id = trip_dispatches.rental_order_id')
            ->join('vehicles', 'vehicles.id = trip_dispatches.vehicle_id')
            ->join('drivers', 'drivers.id = trip_dispatches.driver_id', 'left')
            ->orderBy('trip_dispatches.id', 'DESC');

        if ($status !== null && $status !== '' && in_array($status, ['Issued', 'Completed'], true)) {
            $builder->where('trip_dispatches.status', $status);
        }

        return $builder->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDetailWithRelations(int $id): ?array
    {
        return $this->select('trip_dispatches.*, rental_orders.order_number, rental_orders.start_datetime, rental_orders.end_datetime, rental_orders.service_type, rental_orders.notes as order_notes, customers.name as customer_name, customers.phone as customer_phone, vehicles.police_number, vehicles.brand, vehicles.model, vehicles.current_odometer, vehicles.last_service_km, vehicles.service_interval_km, drivers.full_name as driver_name, drivers.driver_type, drivers.phone_number as driver_phone, drivers.sim_number')
            ->join('rental_orders', 'rental_orders.id = trip_dispatches.rental_order_id')
            ->join('customers', 'customers.id = rental_orders.customer_id')
            ->join('vehicles', 'vehicles.id = trip_dispatches.vehicle_id')
            ->join('drivers', 'drivers.id = trip_dispatches.driver_id', 'left')
            ->where('trip_dispatches.id', $id)
            ->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForOrder(int $orderId): array
    {
        return $this->select('trip_dispatches.*, vehicles.police_number, vehicles.current_odometer, drivers.full_name as driver_name, drivers.driver_type')
            ->join('vehicles', 'vehicles.id = trip_dispatches.vehicle_id')
            ->join('drivers', 'drivers.id = trip_dispatches.driver_id', 'left')
            ->where('trip_dispatches.rental_order_id', $orderId)
            ->orderBy('trip_dispatches.id', 'DESC')
            ->findAll();
    }

    public function countActiveTrips(): int
    {
        return $this->where('status', 'Issued')->countAllResults();
    }

    public function sumCashAdvance(?int $orderId = null): float
    {
        $builder = $this->select('SUM(operational_allowance) as total_cash');
        if ($orderId !== null) {
            $builder->where('rental_order_id', $orderId);
        }
        $row = $builder->first();

        return (float) ($row['total_cash'] ?? 0);
    }
}
