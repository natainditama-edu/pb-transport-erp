<?php

namespace App\Controllers;

use CodeIgniter\I18n\Time;
use App\Models\ActivityLogModel;
use App\Models\UserModel;

class Auth extends BaseController
{
    private const MAX_ATTEMPTS   = 5;
    private const LOCKOUT_WINDOW = 900;

    public function login()
    {
        if (session()->get('is_logged_in')) {
            return redirect()->to(base_url('dashboard'));
        }

        return view('auth/login');
    }

    public function attemptLogin()
    {
        $error = $this->firstValidationError([
            'username' => 'required|max_length[50]',
            'password' => 'required|max_length[255]',
        ]);

        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', t('auth.credentials_required'));
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        $throttleKey = 'login_' . md5($this->request->getIPAddress() . '|' . strtolower($username));
        $throttler   = service('throttler');
        if (! $throttler->check($throttleKey, self::MAX_ATTEMPTS, self::LOCKOUT_WINDOW)) {
            return redirect()->back()->withInput()
                ->with('error', t('auth.throttled'));
        }

        $user = model(UserModel::class)->findActiveByUsername($username);

        // Verify against a dummy hash for unknown users so response time does not reveal valid usernames.
        $hash  = $user['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuK3Q0o8m7p1r2s3t4u5v6w7x8y9z0A1B';
        $valid = password_verify($password, $hash);

        if (! $user || ! $valid) {
            return redirect()->back()->withInput()
                ->with('error', t('auth.invalid_credentials'));
        }

        $throttler->remove($throttleKey);
        model(UserModel::class)->update((int) $user['id'], ['last_login_at' => Time::now()->toDateTimeString()]);

        $savedLocale = session()->get('locale') ?? 'id';
        session()->regenerate(true);
        session()->set([
            'is_logged_in' => true,
            'user_id'      => (int) $user['id'],
            'role_id'      => (int) $user['role_id'],
            'role_name'    => (string) $user['role_name'],
            'username'     => (string) $user['username'],
            'full_name'    => (string) $user['full_name'],
            'locale'       => $savedLocale,
        ]);

        ActivityLogModel::record('LOGIN', 'users', (int) $user['id'], null, ['username' => $user['username']], (int) $user['id']);

        return redirect()->to(base_url('dashboard'));
    }

    public function logout()
    {
        $uid = (int) session()->get('user_id');
        $savedLocale = session()->get('locale') ?? 'id';
        if ($uid > 0) {
            ActivityLogModel::record('LOGOUT', 'users', $uid, null, null, $uid);
        }
        session()->destroy();
        session()->start();
        session()->set('locale', $savedLocale);

        return redirect()->to(base_url('login'))->with('success', t('auth.logged_out'));
    }
}
