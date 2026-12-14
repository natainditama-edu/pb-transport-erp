<?php

namespace App\Models;

use CodeIgniter\Model;

class PartnerPayableModel extends Model
{
    protected $table         = 'partner_payables';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'partner_po_id',
        'vendor_id',
        'amount_payable',
        'amount_paid',
        'balance_due',
        'payment_proof_url',
        'status',
        'settlement_date',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllWithRelations(): array
    {
        return $this->select('partner_payables.*, partner_pos.po_number, partner_pos.rental_order_id, rental_orders.order_number, partner_vendors.vendor_name, partner_vendors.phone_number, partner_vendors.bank_name, partner_vendors.bank_account_number, partner_vendors.bank_account_name')
            ->join('partner_pos', 'partner_pos.id = partner_payables.partner_po_id')
            ->join('rental_orders', 'rental_orders.id = partner_pos.rental_order_id')
            ->join('partner_vendors', 'partner_vendors.id = partner_payables.vendor_id')
            ->orderBy('partner_payables.id', 'DESC')
            ->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByPoId(int $poId): ?array
    {
        return $this->where('partner_po_id', $poId)->first();
    }

    public function sumOpenPayables(): float
    {
        $row = $this->selectSum('balance_due')
            ->where('status', 'Recorded')
            ->first();

        return (float) ($row['balance_due'] ?? 0);
    }

    public function countOpenPayables(): int
    {
        return $this->where('status', 'Recorded')->countAllResults();
    }
}
