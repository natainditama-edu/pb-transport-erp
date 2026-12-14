<?php

namespace App\Services;

use App\Libraries\IdentityPhotoStorage;
use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\I18n\Time;
use Config\Database;
use DomainException;

/**
 * Customer profile changes and identity verification.
 *
 * Verified means a staff member compared the ID photo on file with the customer's ID number.
 * Changing the ID number or replacing the photo voids that check, so the customer returns to pending.
 */
class CustomerService
{
    private BaseConnection $db;
    private IdentityPhotoStorage $photos;

    public function __construct(?BaseConnection $db = null, ?IdentityPhotoStorage $photos = null)
    {
        $this->db     = $db ?? Database::connect();
        $this->photos = $photos ?? new IdentityPhotoStorage();
    }

    /**
     * @param array{name: string, phone: string, email: string, identity_number: string, address: string} $input
     */
    public function update(int $customerId, array $input, int $actorId): void
    {
        $customer = $this->findOrFail($customerId);

        $new = [
            'name'            => trim($input['name']),
            'phone'           => trim($input['phone']),
            'email'           => trim($input['email']) ?: null,
            'identity_number' => trim($input['identity_number']),
            'address'         => trim($input['address']) ?: null,
        ];
        if ($new['identity_number'] !== $customer['identity_number']) {
            $new['is_verified'] = 0;
        }

        $old = array_intersect_key($customer, $new);
        if ($old == $new) {
            return;
        }

        $this->db->table('customers')->where('id', $customerId)->update($new + ['updated_at' => Time::now()->toDateTimeString()]);
        ActivityLogModel::record('UPDATE_CUSTOMER', 'customers', $customerId, $old, $new, $actorId);
    }

    public function replaceIdentityPhoto(int $customerId, UploadedFile $file, int $actorId): void
    {
        $customer = $this->findOrFail($customerId);
        $stored   = $this->photos->storeUpload($file);

        $this->db->table('customers')->where('id', $customerId)->update([
            'identity_photo_path' => $stored,
            'is_verified'         => 0,
            'updated_at'          => Time::now()->toDateTimeString(),
        ]);
        $this->photos->delete($customer['identity_photo_path'] ?? null);

        // The file name is random and meaningless, so the log records only that a photo changed.
        ActivityLogModel::record('UPLOAD_IDENTITY_PHOTO', 'customers', $customerId,
            ['has_photo' => $customer['identity_photo_path'] !== null, 'is_verified' => (int) $customer['is_verified']],
            ['has_photo' => true, 'is_verified' => 0],
            $actorId
        );
    }

    public function verify(int $customerId, int $actorId): void
    {
        $customer = $this->findOrFail($customerId);
        if ((int) $customer['is_verified'] === 1) {
            return;
        }
        if ($this->photos->pathFor($customer['identity_photo_path'] ?? null) === null) {
            throw new DomainException(lang('App.customers.err_verify_without_photo'));
        }

        $this->db->table('customers')->where('id', $customerId)->update([
            'is_verified' => 1,
            'updated_at'  => Time::now()->toDateTimeString(),
        ]);
        ActivityLogModel::record('VERIFY_CUSTOMER', 'customers', $customerId, ['is_verified' => 0], ['is_verified' => 1], $actorId);
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(int $customerId): array
    {
        $customer = $this->db->table('customers')->where('id', $customerId)->where('deleted_at', null)->get()->getRowArray();
        if (! $customer) {
            throw new DomainException(lang('App.customers.err_not_found'));
        }

        return $customer;
    }
}
