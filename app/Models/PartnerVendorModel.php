<?php

namespace App\Models;

use CodeIgniter\Model;

class PartnerVendorModel extends Model
{
    protected $table          = 'partner_vendors';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'vendor_code',
        'vendor_name',
        'contact_person',
        'phone_number',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllActive(): array
    {
        return $this->orderBy('id', 'ASC')->findAll();
    }

    public function registerVendor(array $data): array
    {
        $seq  = $this->withDeleted()->countAllResults() + 1;
        $code = sprintf('VND-%03d', $seq);

        $payload = [
            'vendor_code'         => $code,
            'vendor_name'         => trim((string) ($data['vendor_name'] ?? '')),
            'contact_person'      => trim((string) ($data['contact_person'] ?? '')),
            'phone_number'        => trim((string) ($data['phone_number'] ?? '')),
            'bank_name'           => trim((string) ($data['bank_name'] ?? '')),
            'bank_account_number' => trim((string) ($data['bank_account_number'] ?? '')),
            'bank_account_name'   => trim((string) ($data['bank_account_name'] ?? '')),
        ];

        $id = (int) $this->insert($payload, true);
        return ['id' => $id, 'vendor_code' => $code];
    }
}
