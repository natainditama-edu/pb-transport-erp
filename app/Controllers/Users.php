<?php

namespace App\Controllers;

use App\Services\UserService;
use DomainException;

/**
 * Staff account administration (permission users.manage).
 */
class Users extends BaseController
{
    public function index()
    {
        $users = db_connect()->table('users u')
            ->select('u.id, u.username, u.full_name, u.is_active, u.last_login_at, r.role_name')
            ->join('roles r', 'r.id = u.role_id')
            ->orderBy('u.is_active', 'DESC')
            ->orderBy('u.full_name', 'ASC')
            ->get()
            ->getResultArray();

        return view('settings/users', $this->viewData([
            'title' => t('users.title'),
            'users' => $users,
            'roles' => $this->roleOptions(),
        ]));
    }

    public function show(int $id)
    {
        $user = db_connect()->table('users u')
            ->select('u.id, u.role_id, u.username, u.full_name, u.phone_number, u.is_active, u.last_login_at, u.created_at, u.updated_at, r.role_name')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.id', $id)
            ->get()
            ->getRowArray();

        if (! $user) {
            return redirect()->to(base_url('settings/users'))->with('error', t('users.err_not_found'));
        }

        return view('settings/user_detail', $this->viewData([
            'title'         => $user['full_name'],
            'user'          => $user,
            'roles'         => $this->roleOptions(),
            'isSelf'        => (int) $user['id'] === $this->actorId(),
            'newPassword'   => session()->getFlashdata('new_password'),
        ]));
    }

    public function store()
    {
        $error = $this->firstValidationError([
            'username'     => 'required|min_length[3]|max_length[50]|regex_match[/^[A-Za-z0-9._]+$/]',
            'full_name'    => 'required|max_length[100]',
            'phone_number' => 'required|max_length[20]|regex_match[/^[0-9+ ]+$/]',
            'role_id'      => 'required|is_natural_no_zero',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        try {
            $created = (new UserService())->createUser([
                'username'     => (string) $this->request->getPost('username'),
                'full_name'    => (string) $this->request->getPost('full_name'),
                'phone_number' => (string) $this->request->getPost('phone_number'),
                'role_id'      => (int) $this->request->getPost('role_id'),
            ], $this->actorId());
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        // Flashdata lives for exactly one request, so the password is shown once and then gone.
        return redirect()->to(base_url('settings/users/show/' . $created['id']))
            ->with('success', t('users.msg_created'))
            ->with('new_password', $created['password']);
    }

    public function updateAccess(int $id)
    {
        $error = $this->firstValidationError([
            'role_id'   => 'required|is_natural_no_zero',
            'is_active' => 'required|in_list[0,1]',
        ]);
        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        try {
            (new UserService())->updateAccess(
                $id,
                (int) $this->request->getPost('role_id'),
                $this->request->getPost('is_active') === '1',
                $this->actorId()
            );
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('settings/users/show/' . $id))->with('success', t('users.msg_access_saved'));
    }

    public function resetPassword(int $id)
    {
        if ($id === $this->actorId()) {
            return redirect()->back()->with('error', t('users.err_reset_self'));
        }

        try {
            $password = (new UserService())->resetPassword($id, $this->actorId());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('settings/users/show/' . $id))
            ->with('success', t('users.msg_password_reset'))
            ->with('new_password', $password);
    }

    /**
     * @return list<array{id: int|string, role_name: string}>
     */
    private function roleOptions(): array
    {
        return db_connect()->table('roles')->select('id, role_name')->orderBy('id', 'ASC')->get()->getResultArray();
    }
}
