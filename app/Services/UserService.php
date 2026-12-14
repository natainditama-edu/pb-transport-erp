<?php

namespace App\Services;

use App\Libraries\PasswordGenerator;
use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Config\Database;
use DomainException;

/**
 * Staff accounts: self-service profile and password, plus admin create/edit/reset.
 * Password hashes never leave this class; generated passwords are returned once to be shown once.
 */
class UserService
{
    public const MIN_PASSWORD_LENGTH = 10;

    // bcrypt ignores everything after 72 bytes, so longer input would give a false sense of strength.
    public const MAX_PASSWORD_BYTES = 72;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * @param array{username: string, full_name: string, phone_number: string} $input
     */
    public function updateProfile(int $userId, array $input): void
    {
        $user = $this->findOrFail($userId);

        $new = [
            'username'     => strtolower(trim($input['username'])),
            'full_name'    => trim($input['full_name']),
            'phone_number' => trim($input['phone_number']),
        ];
        $this->assertUsernameFree($new['username'], $userId);

        $old = array_intersect_key($user, $new);
        if ($old === $new) {
            return;
        }

        $this->db->table('users')->where('id', $userId)->update($new + ['updated_at' => Time::now()->toDateTimeString()]);
        ActivityLogModel::record('UPDATE_PROFILE', 'users', $userId, $old, $new, $userId);
    }

    public function changeOwnPassword(int $userId, string $currentPassword, string $newPassword): void
    {
        $user = $this->findOrFail($userId);

        if (! password_verify($currentPassword, (string) $user['password_hash'])) {
            throw new DomainException(lang('App.account.err_current_password'));
        }
        if (hash_equals($currentPassword, $newPassword)) {
            throw new DomainException(lang('App.account.err_password_same'));
        }
        $this->assertPasswordPolicy($newPassword, (string) $user['username']);

        $this->storePassword($userId, $newPassword);
        ActivityLogModel::record('CHANGE_PASSWORD', 'users', $userId, null, null, $userId);
    }

    /**
     * @param array{username: string, full_name: string, phone_number: string, role_id: int} $input
     * @return array{id: int, password: string}
     */
    public function createUser(array $input, int $actorId): array
    {
        $username = strtolower(trim($input['username']));
        $this->assertUsernameFree($username, 0);
        $this->assertRoleExists((int) $input['role_id']);

        $password = PasswordGenerator::generate();
        $now      = Time::now()->toDateTimeString();

        $this->db->table('users')->insert([
            'role_id'       => (int) $input['role_id'],
            'username'      => $username,
            'password_hash' => PasswordGenerator::hash($password),
            'full_name'     => trim($input['full_name']),
            'phone_number'  => trim($input['phone_number']),
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $id = (int) $this->db->insertID();

        ActivityLogModel::record('CREATE_USER', 'users', $id, null, [
            'username' => $username,
            'role_id'  => (int) $input['role_id'],
        ], $actorId);

        return ['id' => $id, 'password' => $password];
    }

    /**
     * Change another user's role and active flag. Users cannot lock themselves out.
     */
    public function updateAccess(int $userId, int $roleId, bool $isActive, int $actorId): void
    {
        $user = $this->findOrFail($userId);
        $this->assertRoleExists($roleId);

        if ($userId === $actorId && (! $isActive || $roleId !== (int) $user['role_id'])) {
            throw new DomainException(lang('App.users.err_self_access'));
        }

        $old = ['role_id' => (int) $user['role_id'], 'is_active' => (int) $user['is_active']];
        $new = ['role_id' => $roleId, 'is_active' => $isActive ? 1 : 0];
        if ($old === $new) {
            return;
        }

        $this->db->table('users')->where('id', $userId)->update($new + ['updated_at' => Time::now()->toDateTimeString()]);
        ActivityLogModel::record('UPDATE_USER_ACCESS', 'users', $userId, $old, $new, $actorId);
    }

    /**
     * Issue a new random password for another user; returned once so the admin can hand it over.
     */
    public function resetPassword(int $userId, int $actorId): string
    {
        $this->findOrFail($userId);

        $password = PasswordGenerator::generate();
        $this->storePassword($userId, $password);
        ActivityLogModel::record('PASSWORD_RESET', 'users', $userId, null, null, $actorId);

        return $password;
    }

    public function assertPasswordPolicy(string $password, string $username): void
    {
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new DomainException(lang('App.account.err_password_short', [self::MIN_PASSWORD_LENGTH]));
        }
        if (strlen($password) > self::MAX_PASSWORD_BYTES) {
            throw new DomainException(lang('App.account.err_password_long', [self::MAX_PASSWORD_BYTES]));
        }
        if (str_contains(strtolower($password), strtolower($username))) {
            throw new DomainException(lang('App.account.err_password_username'));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(int $userId): array
    {
        $user = $this->db->table('users')->where('id', $userId)->get()->getRowArray();
        if (! $user) {
            throw new DomainException(lang('App.users.err_not_found'));
        }

        return $user;
    }

    private function assertUsernameFree(string $username, int $exceptUserId): void
    {
        $taken = $this->db->table('users')
            ->where('username', $username)
            ->where('id !=', $exceptUserId)
            ->countAllResults() > 0;

        if ($taken) {
            throw new DomainException(lang('App.users.err_username_taken'));
        }
    }

    private function assertRoleExists(int $roleId): void
    {
        if ($this->db->table('roles')->where('id', $roleId)->countAllResults() === 0) {
            throw new DomainException(lang('App.roles_admin.err_not_found'));
        }
    }

    private function storePassword(int $userId, string $password): void
    {
        $this->db->table('users')->where('id', $userId)->update([
            'password_hash' => PasswordGenerator::hash($password),
            'updated_at'    => Time::now()->toDateTimeString(),
        ]);
    }
}
