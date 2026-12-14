<?php

namespace App\Models;

use CodeIgniter\Model;

class AccountingJournalModel extends Model
{
    protected $table         = 'accounting_journals';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'journal_code',
        'journal_name',
        'journal_name_en',
        'journal_type',
        'default_account_id',
        'is_active',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listActiveOrdered(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        return $this->where('journal_code', strtoupper(trim($code)))->first();
    }
}
