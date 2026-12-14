<?php

namespace App\Filters;

use App\Libraries\Rbac;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('is_logged_in')) {
            return redirect()->to(base_url('login'))
                ->with('error', lang('App.auth.login_required'));
        }

        // Re-read the account on every request so a deactivation or role change applies immediately.
        $user = db_connect()->table('users u')
            ->select('u.is_active, u.role_id, u.full_name, u.username, r.role_name')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.id', (int) $session->get('user_id'))
            ->get()
            ->getRowArray();

        if (! $user || (int) $user['is_active'] !== 1) {
            $session->destroy();

            return redirect()->to(base_url('login'))
                ->with('error', lang('App.auth.account_disabled'));
        }

        $session->set([
            'role_id'   => (int) $user['role_id'],
            'role_name' => (string) $user['role_name'],
            'full_name' => (string) $user['full_name'],
            'username'  => (string) $user['username'],
        ]);

        if (! empty($arguments)) {
            $authorized = false;
            $userRole = Rbac::currentRole();

            foreach ($arguments as $requirement) {
                if (str_contains((string) $requirement, '.')) {
                    if (Rbac::can((string) $requirement, $userRole)) {
                        $authorized = true;
                        break;
                    }
                } elseif ($userRole === Rbac::SUPER_ROLE || $userRole === $requirement) {
                    $authorized = true;
                    break;
                }
            }

            if (! $authorized) {
                return redirect()->to(base_url('dashboard'))
                    ->with('error', lang('App.auth.access_denied', [Rbac::roleLabel($userRole)]));
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
