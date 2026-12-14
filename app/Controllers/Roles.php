<?php

namespace App\Controllers;

use App\Libraries\Rbac;
use App\Services\RoleService;
use DomainException;

/**
 * Roles and permission assignment (permission roles.manage).
 */
class Roles extends BaseController
{
    public function index()
    {
        $roles = db_connect()->table('roles r')
            ->select('r.id, r.role_name, r.description, r.is_system')
            ->select('(SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS user_count', false)
            ->select('(SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count', false)
            ->orderBy('r.id', 'ASC')
            ->get()
            ->getResultArray();

        return view('settings/roles', $this->viewData([
            'title'            => t('roles_admin.title'),
            'roles'            => $roles,
            'permissionGroups' => Rbac::PERMISSIONS,
            'totalPermissions' => count(Rbac::allPermissions()),
        ]));
    }

    public function show(int $id)
    {
        $role = db_connect()->table('roles')->where('id', $id)->get()->getRowArray();
        if (! $role) {
            return redirect()->to(base_url('settings/roles'))->with('error', t('roles_admin.err_not_found'));
        }

        $isOwner = $role['role_name'] === Rbac::SUPER_ROLE;

        return view('settings/role_detail', $this->viewData([
            'title'            => role_label((string) $role['role_name']),
            'role'             => $role,
            'isOwner'          => $isOwner,
            'granted'          => $isOwner ? Rbac::allPermissions() : (new RoleService())->permissionCodes($id),
            'permissionGroups' => Rbac::PERMISSIONS,
            'members'          => db_connect()->table('users')->select('id, full_name, username, is_active')
                ->where('role_id', $id)->orderBy('full_name', 'ASC')->get()->getResultArray(),
        ]));
    }

    public function store()
    {
        $error = $this->firstValidationError([
            'role_name'     => 'required|min_length[3]|max_length[50]|regex_match[/^[A-Za-z][A-Za-z0-9_]+$/]',
            'role_description' => 'required|max_length[255]',
            'permissions'   => 'permit_empty',
            'permissions.*' => 'permit_empty|max_length[60]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        try {
            $id = (new RoleService())->createRole(
                (string) $this->request->getPost('role_name'),
                (string) $this->request->getPost('role_description'),
                (array) ($this->request->getPost('permissions') ?? []),
                $this->actorId()
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('settings/roles/show/' . $id))->with('success', t('roles_admin.msg_created'));
    }

    public function update(int $id)
    {
        $error = $this->firstValidationError([
            'role_description' => 'required|max_length[255]',
            'permissions'   => 'permit_empty',
            'permissions.*' => 'permit_empty|max_length[60]',
        ]);
        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        try {
            (new RoleService())->updateRole(
                $id,
                (string) $this->request->getPost('role_description'),
                (array) ($this->request->getPost('permissions') ?? []),
                $this->actorId()
            );
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('settings/roles/show/' . $id))->with('success', t('roles_admin.msg_saved'));
    }

    public function delete(int $id)
    {
        try {
            (new RoleService())->deleteRole($id, $this->actorId());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('settings/roles'))->with('success', t('roles_admin.msg_deleted'));
    }
}
