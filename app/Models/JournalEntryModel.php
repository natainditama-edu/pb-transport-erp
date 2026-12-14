<?php

namespace App\Models;

use CodeIgniter\Model;

class JournalEntryModel extends Model
{
    protected $table         = 'journal_entries';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'entry_number',
        'journal_id',
        'entry_date',
        'reference_type',
        'reference_id',
        'memo',
        'total_debit',
        'total_credit',
        'status',
        'posted_by_user_id',
        'posted_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listWithJournal(?string $journalCode = null): array
    {
        $builder = $this->select('journal_entries.*, accounting_journals.journal_code, accounting_journals.journal_name, accounting_journals.journal_name_en, users.full_name as poster_name')
            ->join('accounting_journals', 'accounting_journals.id = journal_entries.journal_id')
            ->join('users', 'users.id = journal_entries.posted_by_user_id', 'left')
            ->orderBy('journal_entries.entry_date', 'DESC')
            ->orderBy('journal_entries.id', 'DESC');

        if ($journalCode !== null && $journalCode !== '') {
            $builder->where('accounting_journals.journal_code', strtoupper($journalCode));
        }

        return $builder->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDetailWithJournal(int $id): ?array
    {
        return $this->select('journal_entries.*, accounting_journals.journal_code, accounting_journals.journal_name, accounting_journals.journal_name_en, users.full_name as poster_name')
            ->join('accounting_journals', 'accounting_journals.id = journal_entries.journal_id')
            ->join('users', 'users.id = journal_entries.posted_by_user_id', 'left')
            ->where('journal_entries.id', $id)
            ->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getItemsWithAccount(int $entryId): array
    {
        return $this->db->table('journal_items ji')
            ->select('ji.*, a.account_code, a.account_name, a.account_name_en, a.account_type')
            ->join('accounts a', 'a.id = ji.account_id')
            ->where('ji.journal_entry_id', $entryId)
            ->orderBy('ji.debit', 'DESC')
            ->orderBy('ji.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * General Ledger lines for an account (or all accounts when $accountId is 0).
     *
     * @return list<array<string, mixed>>
     */
    public function listLedgerLines(int $accountId = 0, int $limit = 100): array
    {
        $builder = $this->db->table('journal_items ji')
            ->select('ji.*, je.entry_number, je.entry_date, je.memo, aj.journal_code, a.account_code, a.account_name, a.account_name_en')
            ->join('journal_entries je', 'je.id = ji.journal_entry_id')
            ->join('accounting_journals aj', 'aj.id = je.journal_id')
            ->join('accounts a', 'a.id = ji.account_id')
            ->where('je.status', 'Posted')
            ->orderBy('je.entry_date', 'DESC')
            ->orderBy('ji.id', 'DESC')
            ->limit($limit);

        if ($accountId > 0) {
            $builder->where('ji.account_id', $accountId);
        }

        return $builder->get()->getResultArray();
    }
}
