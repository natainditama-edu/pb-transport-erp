<?php

namespace App\Models;

use CodeIgniter\Model;

class AccountModel extends Model
{
    protected $table         = 'accounts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'account_code',
        'account_name',
        'account_name_en',
        'account_type',
        'normal_balance',
        'is_reconcilable',
        'is_active',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listActiveOrdered(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('account_code', 'ASC')
            ->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        return $this->where('account_code', $code)->first();
    }

    /**
     * Return trial balance rows computed via the v_trial_balance SQL view.
     *
     * @return list<array<string, mixed>>
     */
    public function getTrialBalance(): array
    {
        return $this->db->table('v_trial_balance')
            ->orderBy('account_code', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Build structured Profit & Loss and Balance Sheet statements from trial balance rows.
     *
     * @return array<string, mixed>
     */
    public function getFinancialStatements(): array
    {
        $rows = $this->getTrialBalance();

        $grouped = [
            'ASSET'     => [],
            'LIABILITY' => [],
            'EQUITY'    => [],
            'REVENUE'   => [],
            'EXPENSE'   => [],
        ];
        $totals = [
            'ASSET'     => 0.0,
            'LIABILITY' => 0.0,
            'EQUITY'    => 0.0,
            'REVENUE'   => 0.0,
            'EXPENSE'   => 0.0,
        ];
        $cashAndBank = 0.0;

        foreach ($rows as $row) {
            $type = (string) $row['account_type'];
            $bal  = (float) $row['ending_balance'];
            if (isset($grouped[$type])) {
                $grouped[$type][] = $row;
                $totals[$type] += $bal;
            }
            if (in_array((string) $row['account_code'], ['1101', '1102'], true)) {
                $cashAndBank += $bal;
            }
        }

        $netIncome = $totals['REVENUE'] - $totals['EXPENSE'];
        $totalEquityWithIncome = $totals['EQUITY'] + $netIncome;

        return [
            'grouped'               => $grouped,
            'totals'                => $totals,
            'netIncome'             => $netIncome,
            'totalEquityWithIncome' => $totalEquityWithIncome,
            'totalLiabAndEquity'    => $totals['LIABILITY'] + $totalEquityWithIncome,
            'cashAndBank'           => $cashAndBank,
        ];
    }

    /**
     * Monthly Revenue, Expense, and Net Profit series from posted journal items for Chart.js.
     *
     * @return array{labels: list<string>, revenue: list<float>, expense: list<float>, net: list<float>}
     */
    public function getMonthlyPerformanceSeries(): array
    {
        $monthExpr = $this->db->DBDriver === 'SQLite3'
            ? "strftime('%Y-%m', je.entry_date)"
            : "DATE_FORMAT(je.entry_date, '%Y-%m')";

        $sql = "SELECT {$monthExpr} AS ym,
                       COALESCE(SUM(CASE WHEN a.account_type = 'REVENUE' THEN ji.credit - ji.debit ELSE 0 END), 0) AS revenue,
                       COALESCE(SUM(CASE WHEN a.account_type = 'EXPENSE' THEN ji.debit - ji.credit ELSE 0 END), 0) AS expense
                FROM journal_entries je
                JOIN journal_items ji ON ji.journal_entry_id = je.id
                JOIN accounts a ON a.id = ji.account_id
                WHERE je.status = 'POSTED'
                  AND a.account_type IN ('REVENUE', 'EXPENSE')
                GROUP BY {$monthExpr}
                ORDER BY ym ASC";

        $rows = $this->db->query($sql)->getResultArray();
        $labels = $revenue = $expense = $net = [];

        foreach ($rows as $r) {
            $rev = round((float) $r['revenue'], 2);
            $exp = round((float) $r['expense'], 2);
            $labels[]  = (string) $r['ym'];
            $revenue[] = $rev;
            $expense[] = $exp;
            $net[]     = round($rev - $exp, 2);
        }

        return [
            'labels'  => $labels,
            'revenue' => $revenue,
            'expense' => $expense,
            'net'     => $net,
        ];
    }
}
