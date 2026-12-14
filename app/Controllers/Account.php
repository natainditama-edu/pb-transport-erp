<?php

namespace App\Controllers;

use App\Services\UserService;
use DomainException;

/**
 * The signed-in user's own profile and password.
 */
class Account extends BaseController
{
    public function index()
    {
        $user = db_connect()->table('users u')
            ->select('u.id, u.username, u.full_name, u.phone_number, u.last_login_at, u.created_at, r.role_name')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.id', $this->actorId())
            ->get()
            ->getRowArray();

        return view('account/index', $this->viewData([
            'title'       => t('account.title'),
            'user'        => $user,
            'minPassword' => UserService::MIN_PASSWORD_LENGTH,
        ]));
    }

    public function updateProfile()
    {
        $error = $this->firstValidationError([
            'username'     => 'required|min_length[3]|max_length[50]|regex_match[/^[A-Za-z0-9._]+$/]',
            'full_name'    => 'required|max_length[100]',
            'phone_number' => 'required|max_length[20]|regex_match[/^[0-9+ ]+$/]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        try {
            (new UserService())->updateProfile($this->actorId(), [
                'username'     => (string) $this->request->getPost('username'),
                'full_name'    => (string) $this->request->getPost('full_name'),
                'phone_number' => (string) $this->request->getPost('phone_number'),
            ]);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('account'))->with('success', t('account.msg_profile_saved'));
    }

    public function changePassword()
    {
        $error = $this->firstValidationError([
            'current_password' => 'required|max_length[255]',
            'new_password'     => 'required|max_length[255]',
            'confirm_password' => 'required|matches[new_password]',
        ]);
        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        // Slow down guessing of the current password from a hijacked session: 5 tries per 15 minutes.
        $throttleKey = 'pwchange_' . $this->actorId();
        if (! service('throttler')->check($throttleKey, 5, 900)) {
            return redirect()->back()->with('error', t('auth.throttled'));
        }

        try {
            (new UserService())->changeOwnPassword(
                $this->actorId(),
                (string) $this->request->getPost('current_password'),
                (string) $this->request->getPost('new_password')
            );
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        service('throttler')->remove($throttleKey);

        // A new session ID after a credential change stops a stolen session cookie from carrying over.
        session()->regenerate(true);

        return redirect()->to(base_url('account'))->with('success', t('account.msg_password_changed'));
    }
}
