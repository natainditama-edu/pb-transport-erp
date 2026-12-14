<?php

namespace App\Services;

use CodeIgniter\I18n\Time;
use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DomainException;

class AccountingService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Post a balanced double-entry move (Odoo account.move + account.move.line pattern).
     *
     * @param list<array{account_code?: string, account_id?: int, partner_label?: ?string, description: string, debit: float, credit: float}> $lines
     * @return array{entry_id: int, entry_number: string}
     */
    public function postBalancedEntry(
        string $journalCode,
        string $entryDate,
        string $memo,
        array $lines,
        int $actorUserId,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): array {
        $journal = $this->db->table('accounting_journals')
            ->where('journal_code', strtoupper(trim($journalCode)))
            ->get()
            ->getRowArray();

        if (! $journal) {
            throw new DomainException(lang('App.accounting.err_entry_not_found'));
        }

        $resolvedLines = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($lines as $line) {
            $debit  = round(max(0.0, (float) ($line['debit'] ?? 0)), 2);
            $credit = round(max(0.0, (float) ($line['credit'] ?? 0)), 2);
            if ($debit <= 0.0 && $credit <= 0.0) {
                continue;
            }

            $accountId = (int) ($line['account_id'] ?? 0);
            if ($accountId <= 0 && ! empty($line['account_code'])) {
                $acc = $this->db->table('accounts')
                    ->where('account_code', trim((string) $line['account_code']))
                    ->get()
                    ->getRowArray();
                $accountId = (int) ($acc['id'] ?? 0);
            }
            if ($accountId <= 0) {
                continue;
            }

            $totalDebit  = round($totalDebit + $debit, 2);
            $totalCredit = round($totalCredit + $credit, 2);

            $resolvedLines[] = [
                'account_id'       => $accountId,
                'partner_label'    => ! empty($line['partner_label']) ? trim((string) $line['partner_label']) : null,
                'line_description' => trim((string) ($line['description'] ?? $memo)),
                'debit'            => $debit,
                'credit'           => $credit,
            ];
        }

        if (count($resolvedLines) < 2 || $totalDebit <= 0.0) {
            throw new DomainException(lang('App.accounting.err_min_two_lines'));
        }

        if (abs($totalDebit - $totalCredit) >= 0.01) {
            throw new DomainException(lang('App.accounting.err_unbalanced', [
                number_format($totalDebit, 0, ',', '.'),
                number_format($totalCredit, 0, ',', '.'),
            ]));
        }

        $now = Time::now()->format('Y-m-d H:i:s');
        $entryNo = $this->nextSequenceNumber('journal_entries', 'entry_number', 'JRN');

        $this->db->table('journal_entries')->insert([
            'entry_number'      => $entryNo,
            'journal_id'        => (int) $journal['id'],
            'entry_date'        => $entryDate,
            'reference_type'    => $referenceType,
            'reference_id'      => $referenceId,
            'memo'              => $memo,
            'total_debit'       => $totalDebit,
            'total_credit'      => $totalCredit,
            'status'            => 'POSTED',
            'posted_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'posted_at'         => $now,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
        $entryId = (int) $this->db->insertID();

        foreach ($resolvedLines as $rl) {
            $this->db->table('journal_items')->insert([
                'journal_entry_id' => $entryId,
                'account_id'       => $rl['account_id'],
                'partner_label'    => $rl['partner_label'],
                'line_description' => $rl['line_description'],
                'debit'            => $rl['debit'],
                'credit'           => $rl['credit'],
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }

        return [
            'entry_id'     => $entryId,
            'entry_number' => $entryNo,
        ];
    }

    public function recordPayment(
        string $paymentType,
        string $paymentMethod,
        string $paymentDate,
        float $amount,
        string $referenceType,
        int $referenceId,
        string $partnerName,
        ?string $paymentReference,
        int $journalEntryId,
        int $actorUserId,
        ?string $notes = null
    ): int {
        $now = Time::now()->format('Y-m-d H:i:s');
        $payNo = $this->nextSequenceNumber('account_payments', 'payment_number', 'PAY');

        $this->db->table('account_payments')->insert([
            'payment_number'      => $payNo,
            'payment_type'        => $paymentType,
            'payment_method'      => $paymentMethod,
            'payment_date'        => $paymentDate,
            'amount'              => round($amount, 2),
            'reference_type'      => $referenceType,
            'reference_id'        => $referenceId,
            'partner_name'        => $partnerName,
            'payment_reference'   => $paymentReference ?: null,
            'journal_entry_id'    => $journalEntryId > 0 ? $journalEntryId : null,
            'recorded_by_user_id' => $actorUserId,
            'notes'               => $notes,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function recordCustomerDeposit(
        int $orderId,
        string $orderNumber,
        string $customerName,
        float $dpAmount,
        string $reference,
        int $actorUserId,
        float $contractTotal = 0.0
    ): void {
        if ($dpAmount <= 0) {
            return;
        }
        $today  = Time::now()->format('Y-m-d');
        $isFull = $contractTotal > 0 && ($dpAmount + 0.01 >= $contractTotal);
        $label  = $isFull ? "Lunas Awal 100% {$orderNumber}" : "DP Sewa {$orderNumber}";

        $entry = $this->postBalancedEntry(
            'BNK1',
            $today,
            $label,
            [
                ['account_code' => '1102', 'partner_label' => $customerName, 'description' => $label, 'debit' => $dpAmount, 'credit' => 0.0],
                ['account_code' => '2102', 'partner_label' => $customerName, 'description' => $label, 'debit' => 0.0, 'credit' => $dpAmount],
            ],
            $actorUserId,
            'RENTAL_ORDER',
            $orderId
        );

        $this->recordPayment(
            'INBOUND',
            'BANK_TRANSFER',
            $today,
            $dpAmount,
            'RENTAL_ORDER_DEPOSIT',
            $orderId,
            $customerName,
            $reference !== '' ? $reference : null,
            $entry['entry_id'],
            $actorUserId,
            $label
        );
    }

    /**
     * Reconcile unearned customer deposit when a Confirmed contract is cancelled before departure.
     */
    public function recordOrderCancellationDepositReversal(
        int $orderId,
        string $orderNumber,
        string $customerName,
        float $dpAmount,
        string $disposition,
        int $actorUserId
    ): void {
        if ($dpAmount <= 0) {
            return;
        }
        $today = Time::now()->format('Y-m-d');

        if (strtoupper($disposition) === 'FORFEIT') {
            $this->postBalancedEntry(
                'MISC',
                $today,
                "Pembatalan kontrak (DP hangus) {$orderNumber}",
                [
                    ['account_code' => '2102', 'partner_label' => $customerName, 'description' => "Reklasifikasi DP batal {$orderNumber}", 'debit' => $dpAmount, 'credit' => 0.0],
                    ['account_code' => '4102', 'partner_label' => $customerName, 'description' => "Pendapatan pembatalan {$orderNumber}", 'debit' => 0.0, 'credit' => $dpAmount],
                ],
                $actorUserId,
                'RENTAL_ORDER_CANCELLATION',
                $orderId
            );
            return;
        }

        $entry = $this->postBalancedEntry(
            'BNK1',
            $today,
            "Refund pembatalan kontrak {$orderNumber}",
            [
                ['account_code' => '2102', 'partner_label' => $customerName, 'description' => "Pengembalian DP batal {$orderNumber}", 'debit' => $dpAmount, 'credit' => 0.0],
                ['account_code' => '1102', 'partner_label' => $customerName, 'description' => "Transfer refund {$orderNumber}", 'debit' => 0.0, 'credit' => $dpAmount],
            ],
            $actorUserId,
            'RENTAL_ORDER_CANCELLATION',
            $orderId
        );

        $this->recordPayment(
            'OUTBOUND',
            'BANK_TRANSFER',
            $today,
            $dpAmount,
            'RENTAL_ORDER_REFUND',
            $orderId,
            $customerName,
            "REFUND-{$orderNumber}",
            $entry['entry_id'],
            $actorUserId,
            "Refund pembatalan {$orderNumber}"
        );
    }

    public function recordDispatchCashAdvance(
        int $dispatchId,
        string $spkNumber,
        string $driverName,
        float $cashAmount,
        int $actorUserId
    ): void {
        if ($cashAmount <= 0) {
            return;
        }
        $today = Time::now()->format('Y-m-d');
        $entry = $this->postBalancedEntry(
            'CSH1',
            $today,
            "Uang jalan {$spkNumber}",
            [
                ['account_code' => '5102', 'partner_label' => $driverName, 'description' => "Uang jalan {$spkNumber}", 'debit' => $cashAmount, 'credit' => 0.0],
                ['account_code' => '1101', 'partner_label' => $driverName, 'description' => "Uang jalan {$spkNumber}", 'debit' => 0.0, 'credit' => $cashAmount],
            ],
            $actorUserId,
            'TRIP_DISPATCH',
            $dispatchId
        );

        $this->recordPayment(
            'OUTBOUND',
            'CASH',
            $today,
            $cashAmount,
            'DISPATCH_CASH_ADVANCE',
            $dispatchId,
            $driverName,
            $spkNumber,
            $entry['entry_id'],
            $actorUserId,
            "Uang jalan {$spkNumber}"
        );
    }

    public function recordPartnerVendorBill(
        int $poId,
        string $poNumber,
        string $vendorName,
        float $totalCost,
        int $actorUserId
    ): void {
        if ($totalCost <= 0) {
            return;
        }
        $this->postBalancedEntry(
            'BILL',
            Time::now()->format('Y-m-d'),
            "PO {$poNumber}",
            [
                ['account_code' => '5101', 'partner_label' => $vendorName, 'description' => "Sub-rental {$poNumber}", 'debit' => $totalCost, 'credit' => 0.0],
                ['account_code' => '2101', 'partner_label' => $vendorName, 'description' => "Utang mitra {$poNumber}", 'debit' => 0.0, 'credit' => $totalCost],
            ],
            $actorUserId,
            'PARTNER_PO',
            $poId
        );
    }

    public function recordCustomerInvoice(
        int $invoiceId,
        string $invoiceNumber,
        string $customerName,
        float $baseNetRevenue,
        float $extraCharges,
        float $appliedDp,
        float $balanceDue,
        int $actorUserId
    ): void {
        $lines = [];
        if ($balanceDue > 0) {
            $lines[] = ['account_code' => '1103', 'partner_label' => $customerName, 'description' => "AR {$invoiceNumber}", 'debit' => $balanceDue, 'credit' => 0.0];
        }
        if ($appliedDp > 0) {
            $lines[] = ['account_code' => '2102', 'partner_label' => $customerName, 'description' => "Reklasifikasi pembayaran awal {$invoiceNumber}", 'debit' => $appliedDp, 'credit' => 0.0];
        }
        if ($baseNetRevenue > 0) {
            $lines[] = ['account_code' => '4101', 'partner_label' => $customerName, 'description' => "Sewa {$invoiceNumber}", 'debit' => 0.0, 'credit' => $baseNetRevenue];
        }
        if ($extraCharges > 0) {
            $lines[] = ['account_code' => '4102', 'partner_label' => $customerName, 'description' => "Tambahan {$invoiceNumber}", 'debit' => 0.0, 'credit' => $extraCharges];
        }

        if (count($lines) >= 2) {
            $this->postBalancedEntry('INV', Time::now()->format('Y-m-d'), "Invoice {$invoiceNumber}", $lines, $actorUserId, 'INVOICE', $invoiceId);
        }
    }

    public function recordInvoiceSettlement(
        int $invoiceId,
        string $invoiceNumber,
        string $customerName,
        float $paidDelta,
        int $actorUserId
    ): void {
        if ($paidDelta <= 0) {
            return;
        }
        $today = Time::now()->format('Y-m-d');
        $entry = $this->postBalancedEntry(
            'BNK1',
            $today,
            "Settlement {$invoiceNumber}",
            [
                ['account_code' => '1102', 'partner_label' => $customerName, 'description' => "Pelunasan {$invoiceNumber}", 'debit' => $paidDelta, 'credit' => 0.0],
                ['account_code' => '1103', 'partner_label' => $customerName, 'description' => "Pelunasan {$invoiceNumber}", 'debit' => 0.0, 'credit' => $paidDelta],
            ],
            $actorUserId,
            'INVOICE',
            $invoiceId
        );

        $this->recordPayment(
            'INBOUND',
            'BANK_TRANSFER',
            $today,
            $paidDelta,
            'INVOICE',
            $invoiceId,
            $customerName,
            $invoiceNumber,
            $entry['entry_id'],
            $actorUserId,
            "Pelunasan {$invoiceNumber}"
        );
    }

    public function recordPartnerSettlement(
        int $payableId,
        string $poNumber,
        string $vendorName,
        float $amount,
        string $reference,
        int $actorUserId
    ): void {
        if ($amount <= 0) {
            return;
        }
        $today = Time::now()->format('Y-m-d');
        $entry = $this->postBalancedEntry(
            'BNK1',
            $today,
            "Partner AP {$poNumber}",
            [
                ['account_code' => '2101', 'partner_label' => $vendorName, 'description' => "Pelunasan mitra {$poNumber}", 'debit' => $amount, 'credit' => 0.0],
                ['account_code' => '1102', 'partner_label' => $vendorName, 'description' => "Transfer bank {$reference}", 'debit' => 0.0, 'credit' => $amount],
            ],
            $actorUserId,
            'PARTNER_PAYABLE',
            $payableId
        );

        $this->recordPayment(
            'OUTBOUND',
            'BANK_TRANSFER',
            $today,
            $amount,
            'PARTNER_PAYABLE',
            $payableId,
            $vendorName,
            $reference,
            $entry['entry_id'],
            $actorUserId,
            "Pelunasan mitra {$poNumber}"
        );
    }

    public function recordMaintenanceExpense(
        int $maintId,
        string $policeNumber,
        string $workshopName,
        float $cost,
        int $actorUserId
    ): void {
        if ($cost <= 0) {
            return;
        }
        $today = Time::now()->format('Y-m-d');
        $entry = $this->postBalancedEntry(
            'BNK1',
            $today,
            "Maintenance {$policeNumber}",
            [
                ['account_code' => '5103', 'partner_label' => $workshopName, 'description' => "Servis {$policeNumber}", 'debit' => $cost, 'credit' => 0.0],
                ['account_code' => '1102', 'partner_label' => $workshopName, 'description' => "Pembayaran bengkel {$policeNumber}", 'debit' => 0.0, 'credit' => $cost],
            ],
            $actorUserId,
            'MAINTENANCE',
            $maintId
        );

        $this->recordPayment(
            'OUTBOUND',
            'BANK_TRANSFER',
            $today,
            $cost,
            'MAINTENANCE',
            $maintId,
            $workshopName,
            "SRV-{$maintId}",
            $entry['entry_id'],
            $actorUserId,
            "Servis {$policeNumber}"
        );
    }

    /**
     * Create and post a manual multi-line general journal entry.
     *
     * @param array<string, mixed> $input
     * @return array{entry_id: int, entry_number: string}
     */
    public function postManualEntry(array $input, int $actorUserId): array
    {
        $journalCode = (string) ($input['journal_code'] ?? 'MISC');
        $entryDate   = (string) ($input['entry_date'] ?? Time::now()->format('Y-m-d'));
        $memo        = trim((string) ($input['memo'] ?? ''));

        $accountIds   = (array) ($input['account_id'] ?? []);
        $partners     = (array) ($input['partner_label'] ?? []);
        $descriptions = (array) ($input['line_description'] ?? []);
        $debits       = (array) ($input['debit'] ?? []);
        $credits      = (array) ($input['credit'] ?? []);

        $lines = [];
        foreach ($accountIds as $idx => $accId) {
            $lines[] = [
                'account_id'    => (int) $accId,
                'partner_label' => (string) ($partners[$idx] ?? ''),
                'description'   => trim((string) ($descriptions[$idx] ?? '')) ?: $memo,
                'debit'         => (float) ($debits[$idx] ?? 0),
                'credit'        => (float) ($credits[$idx] ?? 0),
            ];
        }

        $this->db->transBegin();
        try {
            $res = $this->postBalancedEntry($journalCode, $entryDate, $memo, $lines, $actorUserId, 'MANUAL', null);
            ActivityLogModel::record('POST_JOURNAL_ENTRY', 'journal_entries', $res['entry_id'], null, [
                'entry_number' => $res['entry_number'],
                'memo'         => $memo,
            ], $actorUserId);
            $this->db->transCommit();
            return $res;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function nextSequenceNumber(string $table, string $column, string $prefix): string
    {
        $ym = Time::now()->format('Ym');
        $last = $this->db->table($table)
            ->select($column)
            ->like($column, "{$prefix}-{$ym}-", 'after')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($last && preg_match('/-(\d{4})$/', (string) $last[$column], $m)) {
            $seq = ((int) $m[1]) + 1;
        } else {
            // First document of the month: the number already carries the month, so restart at 1.
            $seq = 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $ym, $seq);
    }
}
