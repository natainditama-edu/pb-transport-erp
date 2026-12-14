<?php

namespace App\Services;

use CodeIgniter\I18n\Time;
use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DomainException;

class FinanceService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
        // Invoice lines use status_label(); load it here so CLI callers (seeders, commands) work too.
        helper('i18n');
    }

    /**
     * Validate >= 50% down payment OR 100% full upfront payment, lock allocated vehicles,
     * confirm contract, and post bank deposit journal.
     *
     * @return array{dp_amount: float, balance_due: float, is_paid_full: bool}
     */
    public function verifyDownPayment(
        int $orderId,
        ?float $dpInput,
        string $reference,
        int $actorUserId,
        string $paymentMode = 'DP_50'
    ): array {
        $order = $this->db->table('rental_orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order) {
            throw new DomainException(lang('App.sales.err_order_not_found'));
        }
        if ($order['status'] === 'CANCELLED') {
            throw new DomainException(lang('App.sales.err_already_cancelled'));
        }
        if (! in_array($order['status'], ['DRAFT', 'AWAITING_DP'], true)) {
            throw new DomainException(lang('App.finance.err_dp_already_ver'));
        }

        $totalAmount = (float) $order['total_amount'];
        $minDp       = round($totalAmount * 0.50, 2);
        $mode        = strtoupper(trim($paymentMode));

        if ($mode === 'FULL_100') {
            $dpAmount = $totalAmount;
        } elseif ($mode === 'DP_50') {
            $dpAmount = $minDp;
        } elseif ($dpInput !== null && $dpInput > 0) {
            $dpAmount = $dpInput;
        } else {
            $dpAmount = $minDp;
        }

        if ($dpAmount + 0.01 < $minDp) {
            throw new DomainException(lang('App.finance.err_dp_below_min', [number_format($minDp, 0, ',', '.')]));
        }
        if ($dpAmount > $totalAmount) {
            $dpAmount = $totalAmount;
        }

        $balanceDue = max(0.0, round($totalAmount - $dpAmount, 2));
        $isPaidFull = ($balanceDue <= 0.01);

        $this->db->transBegin();

        try {
            $now         = Time::now()->format('Y-m-d H:i:s');
            $oldStatus   = $order['status'];
            $refTag      = $isPaidFull ? 'Ref Lunas 100%' : 'Ref DP';
            $notesSuffix = trim($reference) !== '' ? " | {$refTag}: " . trim($reference) : '';

            $this->db->table('rental_orders')->where('id', $orderId)->update([
                'dp_amount'   => $dpAmount,
                'balance_due' => $balanceDue,
                'status'      => 'CONFIRMED',
                'notes'       => trim(($order['notes'] ?? '') . $notesSuffix) ?: null,
                'updated_at'  => $now,
            ]);

            $items = $this->db->table('rental_order_items')
                ->where('rental_order_id', $orderId)
                ->where('vehicle_id IS NOT NULL', null, false)
                ->get()
                ->getResultArray();

            foreach ($items as $item) {
                $this->db->table('vehicles')
                    ->where('id', (int) $item['vehicle_id'])
                    ->where('status', 'AVAILABLE')
                    ->update([
                        'status'     => 'RESERVED',
                        'updated_at' => $now,
                    ]);
            }

            $cust = $this->db->table('customers')->where('id', (int) $order['customer_id'])->get()->getRowArray();
            (new AccountingService($this->db))->recordCustomerDeposit(
                $orderId,
                (string) $order['order_number'],
                (string) ($cust['name'] ?? 'Customer'),
                $dpAmount,
                trim($reference),
                $actorUserId,
                $totalAmount
            );

            ActivityLogModel::record(
                'VERIFY_DP_CONFIRM',
                'rental_orders',
                $orderId,
                ['status' => $oldStatus, 'dp_amount' => (float) $order['dp_amount']],
                ['status' => 'CONFIRMED', 'dp_amount' => $dpAmount, 'is_paid_full' => $isPaidFull, 'reference' => $reference],
                $actorUserId
            );

            $this->db->transCommit();

            return [
                'dp_amount'    => $dpAmount,
                'balance_due'  => $balanceDue,
                'is_paid_full' => $isPaidFull,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Post an immutable customer invoice, its 1-to-1 AR ledger record, and double-entry revenue journal.
     * Automatically marks the invoice Paid (and closes Returned orders) when upfront payment covers 100% of grand_total.
     *
     * @param array<string, mixed> $input
     */
    public function createAndPostInvoice(array $input, int $actorUserId): int
    {
        $orderId = (int) ($input['rental_order_id'] ?? 0);
        $order   = $this->db->table('rental_orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order) {
            throw new DomainException(lang('App.sales.err_order_not_found'));
        }
        if ($order['status'] === 'CANCELLED') {
            throw new DomainException(lang('App.sales.err_already_cancelled'));
        }
        if (in_array($order['status'], ['DRAFT', 'AWAITING_DP'], true)) {
            throw new DomainException(lang('App.fleet.err_dp_not_verified'));
        }

        $existing = $this->db->table('invoices')->where('rental_order_id', $orderId)->get()->getRowArray();
        if ($existing) {
            return (int) $existing['id'];
        }

        $extraCharges = max(0.0, (float) ($input['extra_charges'] ?? 0));
        $discount     = max(0.0, (float) ($input['discount'] ?? 0));
        $baseSubtotal = (float) $order['total_amount'] + $extraCharges;
        $grandTotal   = max(0.0, $baseSubtotal - $discount);
        $paidAmount   = min($grandTotal, (float) $order['dp_amount']);
        $balanceDue   = max(0.0, round($grandTotal - $paidAmount, 2));

        $this->db->transBegin();

        try {
            $now       = Time::now()->format('Y-m-d H:i:s');
            $invNumber = (new RentalService($this->db))->nextDocumentNumber('invoices', 'invoice_number', 'INV');
            $dueDate   = (string) ($input['due_date'] ?? Time::now()->addDays(3)->format('Y-m-d'));
            $invStatus = $balanceDue <= 0.01 ? 'PAID' : 'POSTED';

            $this->db->table('invoices')->insert([
                'invoice_number'  => $invNumber,
                'rental_order_id' => $orderId,
                'customer_id'     => (int) $order['customer_id'],
                'invoice_date'    => Time::now()->format('Y-m-d'),
                'due_date'        => $dueDate,
                'subtotal'        => $baseSubtotal,
                'discount'        => $discount,
                'grand_total'     => $grandTotal,
                'paid_amount'     => $paidAmount,
                'balance_due'     => $balanceDue,
                'status'          => $invStatus,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $invoiceId = (int) $this->db->insertID();

            $orderItems = $this->db->table('rental_order_items roi')
                ->select('roi.*, vc.category_name')
                ->join('vehicle_categories vc', 'vc.id = roi.category_id')
                ->where('roi.rental_order_id', $orderId)
                ->get()
                ->getResultArray();

            $durationHours = max(1, (int) ($order['duration_hours'] ?? 1));
            foreach ($orderItems as $oi) {
                $serviceLabel = status_label((string) $order['service_type']);
                $this->db->table('invoice_items')->insert([
                    'invoice_id'       => $invoiceId,
                    'item_description' => "{$oi['category_name']} - {$serviceLabel} ({$durationHours} " . lang('App.common.hours') . ")",
                    'qty'              => $durationHours,
                    'unit_price'       => (float) $oi['hourly_rate'],
                    'subtotal'         => (float) $oi['subtotal'],
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }

            if ($extraCharges > 0) {
                $extraDesc = trim((string) ($input['extra_description'] ?? '')) ?: status_label('REVENUE');
                $this->db->table('invoice_items')->insert([
                    'invoice_id'       => $invoiceId,
                    'item_description' => $extraDesc,
                    'qty'              => 1,
                    'unit_price'       => $extraCharges,
                    'subtotal'         => $extraCharges,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }

            $arStatus = 'UNPAID';
            if ($balanceDue <= 0.01) {
                $arStatus = 'PAID';
            } elseif ($paidAmount > 0) {
                $arStatus = 'PARTIALLY_PAID';
            }

            $this->db->table('account_receivables')->insert([
                'invoice_id'        => $invoiceId,
                'customer_id'       => (int) $order['customer_id'],
                'total_receivable'  => $grandTotal,
                'amount_paid'       => $paidAmount,
                'remaining_balance' => $balanceDue,
                'status'            => $arStatus,
                'last_payment_date' => $paidAmount > 0 ? Time::now()->format('Y-m-d') : null,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            $orderUpdate = [
                'total_amount' => $grandTotal,
                'balance_due'  => $balanceDue,
                'updated_at'   => $now,
            ];
            if ($balanceDue <= 0.01 && $order['status'] === 'RETURNED') {
                $orderUpdate['status'] = 'CLOSED';
            }
            $this->db->table('rental_orders')->where('id', $orderId)->update($orderUpdate);

            $cust     = $this->db->table('customers')->where('id', (int) $order['customer_id'])->get()->getRowArray();
            $baseNet  = max(0.0, (float) $order['total_amount'] - $discount);
            $extraNet = max(0.0, $grandTotal - $baseNet);
            (new AccountingService($this->db))->recordCustomerInvoice(
                $invoiceId,
                $invNumber,
                (string) ($cust['name'] ?? 'Customer'),
                $baseNet,
                $extraNet,
                $paidAmount,
                $balanceDue,
                $actorUserId
            );

            ActivityLogModel::record('POST_INVOICE', 'invoices', $invoiceId, null, [
                'invoice_number' => $invNumber,
                'grand_total'    => $grandTotal,
                'paid_amount'    => $paidAmount,
                'balance_due'    => $balanceDue,
                'status'         => $invStatus,
            ], $actorUserId);

            $this->db->transCommit();
            return $invoiceId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Record final customer payment, settle AR 100%, post bank receipt journal, and close Returned order.
     */
    public function payInvoice(int $invoiceId, int $actorUserId): void
    {
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->get()->getRowArray();
        if (! $invoice) {
            throw new DomainException(lang('App.finance.err_inv_not_found'));
        }
        if ($invoice['status'] === 'PAID') {
            throw new DomainException(lang('App.finance.err_inv_already_paid'));
        }

        $this->db->transBegin();

        try {
            $now        = Time::now()->format('Y-m-d H:i:s');
            $grandTotal = (float) $invoice['grand_total'];
            $paidDelta  = max(0.0, $grandTotal - (float) $invoice['paid_amount']);

            $this->db->table('invoices')->where('id', $invoiceId)->update([
                'paid_amount' => $grandTotal,
                'balance_due' => 0.00,
                'status'      => 'PAID',
                'updated_at'  => $now,
            ]);

            $this->db->table('account_receivables')->where('invoice_id', $invoiceId)->update([
                'amount_paid'       => $grandTotal,
                'remaining_balance' => 0.00,
                'status'            => 'PAID',
                'last_payment_date' => Time::now()->format('Y-m-d'),
                'updated_at'        => $now,
            ]);

            $orderId     = (int) $invoice['rental_order_id'];
            $order       = $this->db->table('rental_orders')->where('id', $orderId)->get()->getRowArray();
            $orderUpdate = [
                'balance_due' => 0.00,
                'updated_at'  => $now,
            ];
            if ($order && $order['status'] === 'RETURNED') {
                $openSpk = $this->db->table('trip_dispatches')
                    ->where('rental_order_id', $orderId)
                    ->where('status', 'ISSUED')
                    ->countAllResults();

                if ($openSpk === 0) {
                    $orderUpdate['status'] = 'CLOSED';
                }
            }
            $this->db->table('rental_orders')->where('id', $orderId)->update($orderUpdate);

            $cust = $this->db->table('customers')->where('id', (int) $invoice['customer_id'])->get()->getRowArray();
            (new AccountingService($this->db))->recordInvoiceSettlement(
                $invoiceId,
                (string) $invoice['invoice_number'],
                (string) ($cust['name'] ?? 'Customer'),
                $paidDelta,
                $actorUserId
            );

            ActivityLogModel::record(
                'PAY_INVOICE',
                'invoices',
                $invoiceId,
                ['status' => $invoice['status'], 'balance_due' => (float) $invoice['balance_due']],
                ['status' => 'PAID', 'balance_due' => 0.00],
                $actorUserId
            );

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Settle B2B partner payable liability, post outbound bank journal, and close Partner PO.
     */
    public function settlePartnerPayable(int $payableId, string $proofRef, int $actorUserId): void
    {
        $payable = $this->db->table('partner_payables')->where('id', $payableId)->get()->getRowArray();
        if (! $payable) {
            throw new DomainException(lang('App.finance.err_ap_not_found'));
        }
        if ($payable['status'] === 'PAID') {
            throw new DomainException(lang('App.finance.err_ap_already_paid'));
        }

        $this->db->transBegin();

        try {
            $now    = Time::now()->format('Y-m-d H:i:s');
            $amount = (float) $payable['amount_payable'];
            $ref    = trim($proofRef) !== '' ? trim($proofRef) : ('TRF-MITRA-' . Time::now()->format('YmdHis'));

            $this->db->table('partner_payables')->where('id', $payableId)->update([
                'amount_paid'       => $amount,
                'balance_due'       => 0.00,
                'payment_reference' => $ref,
                'status'            => 'PAID',
                'settlement_date'   => Time::now()->format('Y-m-d'),
                'updated_at'        => $now,
            ]);

            $this->db->table('partner_pos')->where('id', (int) $payable['partner_po_id'])->update([
                'status'     => 'CLOSED',
                'updated_at' => $now,
            ]);

            $poRow  = $this->db->table('partner_pos')->where('id', (int) $payable['partner_po_id'])->get()->getRowArray();
            $vndRow = $this->db->table('partner_vendors')->where('id', (int) $payable['vendor_id'])->get()->getRowArray();
            (new AccountingService($this->db))->recordPartnerSettlement(
                $payableId,
                (string) ($poRow['po_number'] ?? 'PO'),
                (string) ($vndRow['vendor_name'] ?? 'Partner Vendor'),
                $amount,
                $ref,
                $actorUserId
            );

            ActivityLogModel::record(
                'SETTLE_PARTNER_PAYABLE',
                'partner_payables',
                $payableId,
                ['status' => 'UNPAID', 'balance_due' => (float) $payable['balance_due']],
                ['status' => 'PAID', 'balance_due' => 0.00, 'reference' => $ref],
                $actorUserId
            );

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
