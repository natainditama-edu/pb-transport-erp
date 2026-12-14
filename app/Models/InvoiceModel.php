<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoiceModel extends Model
{
    protected $table         = 'invoices';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'invoice_number',
        'rental_order_id',
        'customer_id',
        'invoice_date',
        'due_date',
        'subtotal',
        'discount',
        'tax',
        'grand_total',
        'paid_amount',
        'balance_due',
        'status',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllWithRelations(): array
    {
        return $this->select('invoices.*, rental_orders.order_number, customers.name as customer_name, customers.phone as customer_phone, account_receivables.status as ar_status')
            ->join('rental_orders', 'rental_orders.id = invoices.rental_order_id')
            ->join('customers', 'customers.id = invoices.customer_id')
            ->join('account_receivables', 'account_receivables.invoice_id = invoices.id', 'left')
            ->orderBy('invoices.id', 'DESC')
            ->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDetailWithReceivable(int $id): ?array
    {
        return $this->select('invoices.*, rental_orders.order_number, rental_orders.status as order_status, customers.name as customer_name, customers.phone as customer_phone, customers.address as customer_address, account_receivables.amount_paid as ar_paid, account_receivables.remaining_balance as ar_remaining, account_receivables.status as ar_status, account_receivables.last_payment_date')
            ->join('rental_orders', 'rental_orders.id = invoices.rental_order_id')
            ->join('customers', 'customers.id = invoices.customer_id')
            ->join('account_receivables', 'account_receivables.invoice_id = invoices.id', 'left')
            ->where('invoices.id', $id)
            ->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findLatestForOrder(int $orderId): ?array
    {
        return $this->where('rental_order_id', $orderId)
            ->orderBy('id', 'DESC')
            ->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getItems(int $invoiceId): array
    {
        return $this->db->table('invoice_items')
            ->where('invoice_id', $invoiceId)
            ->get()
            ->getResultArray();
    }

    public function sumOpenReceivables(): float
    {
        $row = $this->db->table('account_receivables')
            ->selectSum('remaining_balance')
            ->whereIn('status', ['UNPAID', 'PARTIALLY_PAID'])
            ->get()
            ->getRowArray();

        return (float) ($row['remaining_balance'] ?? 0);
    }

    public function countUnpaidInvoices(): int
    {
        return $this->where('status !=', 'PAID')->countAllResults();
    }
}
