<?php

namespace App\Services;

use App\Libraries\Rbac;
use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Config\Database;
use DomainException;

/**
 * Roles and their permissions. OWNER is fixed (always every permission); built-in roles keep
 * their code but their permissions can be edited; custom roles can be deleted once no user holds them.
 */
class RoleService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * @param list<string> $permissions
     */
    public function createRole(string $code, string $description, array $permissions, int $actorId): int
    {
        $code = strtoupper(trim($code));
        if (preg_match('/^[A-Z][A-Z0-9_]{2,49}$/', $code) !== 1) {
            throw new DomainException(lang('App.roles_admin.err_code_format'));
        }
        if ($this->db->table('roles')->where('role_name', $code)->countAllResults() > 0) {
            throw new DomainException(lang('App.roles_admin.err_code_taken'));
        }

        $now = Time::now()->toDateTimeString();

        $this->db->transStart();
        $this->db->table('roles')->insert([
            'role_name'   => $code,
            'description' => trim($description),
            'is_system'   => 0,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $roleId = (int) $this->db->insertID();
        $this->syncPermissions($roleId, $permissions);
        $this->db->transComplete();

        ActivityLogModel::record('CREATE_ROLE', 'roles', $roleId, null, [
            'role_name'   => $code,
            'permissions' => $this->cleanPermissions($permissions),
        ], $actorId);

        return $roleId;
    }

    /**
     * @param list<string> $permissions
     */
    public function updateRole(int $roleId, string $description, array $permissions, int $actorId): void
    {
        $role = $this->findOrFail($roleId);
        if ($role['role_name'] === Rbac::SUPER_ROLE) {
            throw new DomainException(lang('App.roles_admin.err_owner_locked'));
        }

        $oldPermissions = $this->permissionCodes($roleId);
        $newPermissions = $this->cleanPermissions($permissions);

        $this->db->transStart();
        $this->db->table('roles')->where('id', $roleId)->update([
            'description' => trim($description),
            'updated_at'  => Time::now()->toDateTimeString(),
        ]);
        $this->syncPermissions($roleId, $newPermissions);
        $this->db->transComplete();
        Rbac::clearCache();

        ActivityLogModel::record('UPDATE_ROLE', 'roles', $roleId, [
            'description' => $role['description'],
            'permissions' => $oldPermissions,
        ], [
            'description' => trim($description),
            'permissions' => $newPermissions,
        ], $actorId);
    }

    public function deleteRole(int $roleId, int $actorId): void
    {
        $role = $this->findOrFail($roleId);
        if ((int) $role['is_system'] === 1) {
            throw new DomainException(lang('App.roles_admin.err_system_role'));
        }
        if ($this->db->table('users')->where('role_id', $roleId)->countAllResults() > 0) {
            throw new DomainException(lang('App.roles_admin.err_role_in_use'));
        }

        // Explicit child delete: SQLite only enforces ON DELETE CASCADE when foreign keys are enabled.
        $this->db->transStart();
        $this->db->table('role_permissions')->where('role_id', $roleId)->delete();
        $this->db->table('roles')->where('id', $roleId)->delete();
        $this->db->transComplete();
        ActivityLogModel::record('DELETE_ROLE', 'roles', $roleId, ['role_name' => $role['role_name']], null, $actorId);
    }

    /**
     * @return list<string>
     */
    public function permissionCodes(int $roleId): array
    {
        $rows = $this->db->table('role_permissions rp')
            ->select('p.code')
            ->join('permissions p', 'p.id = rp.permission_id')
            ->where('rp.role_id', $roleId)
            ->orderBy('p.code', 'ASC')
            ->get()
            ->getResultArray();

        return array_column($rows, 'code');
    }

    /**
     * Keep only codes the application actually checks; unknown input is dropped, not stored.
     *
     * @param list<mixed> $permissions
     * @return list<string>
     */
    private function cleanPermissions(array $permissions): array
    {
        $valid = array_values(array_intersect(Rbac::allPermissions(), array_map('strval', $permissions)));
        sort($valid);

        return $valid;
    }

    /**
     * @param list<mixed> $permissions
     */
    private function syncPermissions(int $roleId, array $permissions): void
    {
        $codes = $this->cleanPermissions($permissions);
        $this->db->table('role_permissions')->where('role_id', $roleId)->delete();
        if ($codes === []) {
            return;
        }

        $ids = $this->db->table('permissions')->select('id')->whereIn('code', $codes)->get()->getResultArray();
        $this->db->table('role_permissions')->insertBatch(array_map(
            static fn (array $row): array => ['role_id' => $roleId, 'permission_id' => (int) $row['id']],
            $ids
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(int $roleId): array
    {
        $role = $this->db->table('roles')->where('id', $roleId)->get()->getRowArray();
        if (! $role) {
            throw new DomainException(lang('App.roles_admin.err_not_found'));
        }

        return $role;
    }
}
