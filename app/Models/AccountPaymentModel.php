<?php

namespace App\Models;

use CodeIgniter\Model;

class AccountPaymentModel extends Model
{
    protected $table         = 'account_payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'payment_number',
        'payment_type',
        'payment_method',
        'payment_date',
        'amount',
        'reference_type',
        'reference_id',
        'partner_name',
        'payment_reference',
        'journal_entry_id',
        'recorded_by_user_id',
        'notes',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllWithJournal(?string $type = null): array
    {
        $builder = $this->select('account_payments.*, journal_entries.entry_number, users.full_name as recorder_name')
            ->join('journal_entries', 'journal_entries.id = account_payments.journal_entry_id', 'left')
            ->join('users', 'users.id = account_payments.recorded_by_user_id', 'left')
            ->orderBy('account_payments.payment_date', 'DESC')
            ->orderBy('account_payments.id', 'DESC');

        if ($type !== null && in_array($type, ['INBOUND', 'OUTBOUND'], true)) {
            $builder->where('account_payments.payment_type', $type);
        }

        return $builder->findAll();
    }
}
