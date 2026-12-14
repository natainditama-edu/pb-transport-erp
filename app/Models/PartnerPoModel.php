<?php

namespace App\Models;

use CodeIgniter\Model;

class PartnerPoModel extends Model
{
    protected $table         = 'partner_pos';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'po_number',
        'rental_order_id',
        'vendor_id',
        'po_date',
        'start_datetime',
        'end_datetime',
        'total_cost',
        'status',
        'notes',
        'cancel_reason',
        'cancelled_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listWithRelations(?string $status = null): array
    {
        $builder = $this->select('partner_pos.*, rental_orders.order_number, partner_vendors.vendor_name, partner_vendors.contact_person, partner_vendors.phone_number')
            ->join('rental_orders', 'rental_orders.id = partner_pos.rental_order_id')
            ->join('partner_vendors', 'partner_vendors.id = partner_pos.vendor_id')
            ->orderBy('partner_pos.id', 'DESC');

        if ($status !== null && $status !== '' && in_array($status, ['DRAFT', 'APPROVED', 'UNIT_RECEIVED', 'CLOSED', 'CANCELLED'], true)) {
            $builder->where('partner_pos.status', $status);
        }

        return $builder->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDetailWithVendor(int $id): ?array
    {
        return $this->select('partner_pos.*, rental_orders.order_number, partner_vendors.vendor_name, partner_vendors.contact_person, partner_vendors.phone_number, partner_vendors.bank_name, partner_vendors.bank_account_number, partner_vendors.bank_account_name')
            ->join('rental_orders', 'rental_orders.id = partner_pos.rental_order_id')
            ->join('partner_vendors', 'partner_vendors.id = partner_pos.vendor_id')
            ->where('partner_pos.id', $id)
            ->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findLatestForOrder(int $orderId): ?array
    {
        return $this->select('partner_pos.*, partner_vendors.vendor_name')
            ->join('partner_vendors', 'partner_vendors.id = partner_pos.vendor_id')
            ->where('partner_pos.rental_order_id', $orderId)
            ->orderBy('partner_pos.id', 'DESC')
            ->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getItemsWithCategory(int $poId): array
    {
        return $this->db->table('partner_po_items poi')
            ->select('poi.*, vc.category_name')
            ->join('vehicle_categories vc', 'vc.id = poi.category_id')
            ->where('poi.partner_po_id', $poId)
            ->get()
            ->getResultArray();
    }

    public function sumActivePartnerCost(?int $orderId = null): float
    {
        $builder = $this->selectSum('total_cost')->whereNotIn('status', ['CANCELLED']);
        if ($orderId !== null) {
            $builder->where('rental_order_id', $orderId);
        }
        $row = $builder->first();

        return (float) ($row['total_cost'] ?? 0);
    }

    public function countPendingAction(): int
    {
        return $this->whereIn('status', ['DRAFT', 'APPROVED'])->countAllResults();
    }
}
