<?php

namespace App\Models;

use CodeIgniter\Model;

class CustomerModel extends Model
{
    protected $table          = 'customers';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'customer_code',
        'name',
        'phone',
        'email',
        'identity_number',
        'identity_photo_path',
        'address',
        'is_verified',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listActiveOrderedByName(): array
    {
        return $this->orderBy('name', 'ASC')->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRecentActive(): array
    {
        return $this->orderBy('id', 'DESC')->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchKeyword(string $keyword, int $limit = 10): array
    {
        return $this->groupStart()
                ->like('name', $keyword)
                ->orLike('phone', $keyword)
                ->orLike('customer_code', $keyword)
            ->groupEnd()
            ->orderBy('id', 'DESC')
            ->findAll($limit);
    }

    public function registerCustomer(array $data): array
    {
        $seq = $this->withDeleted()->countAllResults() + 1;
        $code = sprintf('CUST-%04d', $seq);

        $payload = [
            'customer_code'      => $code,
            'name'               => trim((string) ($data['name'] ?? '')),
            'phone'              => trim((string) ($data['phone'] ?? '')),
            'email'              => trim((string) ($data['email'] ?? '')) ?: null,
            'identity_number'    => trim((string) ($data['identity_number'] ?? '')),
            'identity_photo_path' => null,
            'address'            => trim((string) ($data['address'] ?? '')) ?: null,
            'is_verified'        => 0,
        ];

        $id = (int) $this->insert($payload, true);
        return ['id' => $id, 'customer_code' => $code];
    }
}
