<?php

namespace App\Models;

use CodeIgniter\Model;

class RentalOrderModel extends Model
{
    protected $table         = 'rental_orders';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_number',
        'customer_id',
        'user_id',
        'order_date',
        'service_type',
        'start_datetime',
        'end_datetime',
        'duration_days',
        'total_amount',
        'dp_amount',
        'balance_due',
        'status',
        'notes',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listWithCustomer(?string $status = null): array
    {
        $builder = $this->select('rental_orders.*, customers.name as customer_name, customers.phone as customer_phone')
            ->join('customers', 'customers.id = rental_orders.customer_id')
            ->orderBy('rental_orders.id', 'DESC');

        if ($status !== null && $status !== '' && in_array($status, ['Draft', 'Reserved', 'Confirmed', 'InTrip', 'Returned', 'Closed', 'Cancelled'], true)) {
            $builder->where('rental_orders.status', $status);
        }

        return $builder->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDetailWithCustomer(int $id): ?array
    {
        return $this->select('rental_orders.*, customers.name as customer_name, customers.phone as customer_phone, customers.email as customer_email, customers.identity_number, customers.address as customer_address, users.full_name as creator_name')
            ->join('customers', 'customers.id = rental_orders.customer_id')
            ->join('users', 'users.id = rental_orders.user_id')
            ->where('rental_orders.id', $id)
            ->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllocatedItems(int $orderId): array
    {
        return $this->db->table('rental_order_items roi')
            ->select('roi.*, vc.category_name, v.police_number, v.brand, v.model, v.current_odometer')
            ->join('vehicle_categories vc', 'vc.id = roi.category_id')
            ->join('vehicles v', 'v.id = roi.vehicle_id', 'left')
            ->where('roi.rental_order_id', $orderId)
            ->get()
            ->getResultArray();
    }

    /**
     * Return active orders tailored to the logged-in user's operational responsibility.
     *
     * @return list<array<string, mixed>>
     */
    public function listActionQueueForRole(string $role, int $limit = 8): array
    {
        $builder = $this->select('rental_orders.*, customers.name as customer_name, customers.phone as customer_phone, td.id as dispatch_id, td.status as dispatch_status, inv.id as invoice_id, inv.status as invoice_status')
            ->join('customers', 'customers.id = rental_orders.customer_id')
            ->join('trip_dispatches td', 'td.rental_order_id = rental_orders.id', 'left')
            ->join('invoices inv', 'inv.rental_order_id = rental_orders.id', 'left');

        if ($role === 'SALES_ADMIN') {
            $builder->whereIn('rental_orders.status', ['Draft', 'Reserved', 'Confirmed']);
        } elseif ($role === 'FLEET_OFFICER') {
            $builder->whereIn('rental_orders.status', ['Confirmed', 'InTrip']);
        } elseif ($role === 'FINANCE') {
            $builder->whereIn('rental_orders.status', ['Draft', 'Reserved', 'Returned'])
                ->orGroupStart()
                    ->where('inv.id IS NOT NULL', null, false)
                    ->where('inv.status !=', 'Paid')
                ->groupEnd();
        } else {
            $builder->whereIn('rental_orders.status', ['Draft', 'Reserved', 'Confirmed', 'InTrip', 'Returned']);
        }

        return $builder->groupBy('rental_orders.id')->orderBy('rental_orders.id', 'DESC')->findAll($limit);
    }

    public function countPendingDp(): int
    {
        return $this->whereIn('status', ['Draft', 'Reserved'])->countAllResults();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForDpVerification(): array
    {
        return $this->select('rental_orders.*, customers.name as customer_name, customers.phone as customer_phone')
            ->join('customers', 'customers.id = rental_orders.customer_id')
            ->whereNotIn('rental_orders.status', ['Cancelled'])
            ->orderBy('rental_orders.id', 'DESC')
            ->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listReadyForInvoice(): array
    {
        return $this->select('rental_orders.id, rental_orders.order_number, rental_orders.total_amount, rental_orders.dp_amount, customers.name as customer_name')
            ->join('customers', 'customers.id = rental_orders.customer_id')
            ->join('invoices inv', 'inv.rental_order_id = rental_orders.id', 'left')
            ->where('inv.id', null)
            ->whereIn('rental_orders.status', ['Confirmed', 'InTrip', 'Returned'])
            ->orderBy('rental_orders.id', 'DESC')
            ->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listConfirmedForProfit(): array
    {
        return $this->select('rental_orders.*, customers.name as customer_name')
            ->join('customers', 'customers.id = rental_orders.customer_id')
            ->whereIn('rental_orders.status', ['Confirmed', 'InTrip', 'Returned', 'Closed'])
            ->orderBy('rental_orders.id', 'DESC')
            ->findAll();
    }

    /**
     * Per-contract profitability: contract value minus partner PO cost and driver cash advance.
     *
     * @return list<array<string, mixed>>
     */
    public function listProfitability(): array
    {
        $sql = "SELECT ro.*, c.name AS customer_name,
                    COALESCE((SELECT SUM(po.total_cost) FROM partner_pos po
                              WHERE po.rental_order_id = ro.id AND po.status <> 'Cancelled'), 0) AS partner_cost,
                    COALESCE((SELECT SUM(td.fuel_allowance + td.toll_parking_allowance) FROM trip_dispatches td
                              WHERE td.rental_order_id = ro.id), 0) AS driver_advance
                FROM rental_orders ro
                JOIN customers c ON c.id = ro.customer_id
                WHERE ro.status IN ('Confirmed', 'InTrip', 'Returned', 'Closed')
                ORDER BY ro.id DESC";

        $rows = $this->db->query($sql)->getResultArray();
        foreach ($rows as &$row) {
            $row['net_profit'] = (float) $row['total_amount'] - (float) $row['partner_cost'] - (float) $row['driver_advance'];
        }
        unset($row);

        return $rows;
    }

    public function sumConfirmedRevenue(): float
    {
        $row = $this->selectSum('total_amount')
            ->whereIn('status', ['Confirmed', 'InTrip', 'Returned', 'Closed'])
            ->first();

        return (float) ($row['total_amount'] ?? 0);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchKeyword(string $keyword, int $limit = 10): array
    {
        return $this->select('rental_orders.id, rental_orders.order_number, rental_orders.status, rental_orders.start_datetime, rental_orders.total_amount, customers.name as customer_name')
            ->join('customers', 'customers.id = rental_orders.customer_id')
            ->groupStart()
                ->like('rental_orders.order_number', $keyword)
                ->orLike('customers.name', $keyword)
                ->orLike('customers.phone', $keyword)
            ->groupEnd()
            ->orderBy('rental_orders.id', 'DESC')
            ->findAll($limit);
    }
}
