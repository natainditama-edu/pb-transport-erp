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

        if (! empty($arguments)) {
            $authorized = false;
            $userRole = Rbac::currentRole();

            foreach ($arguments as $requirement) {
                if (str_contains((string) $requirement, '.')) {
                    if (Rbac::can((string) $requirement, $userRole)) {
                        $authorized = true;
                        break;
                    }
                } elseif ($userRole === 'OWNER' || $userRole === $requirement) {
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
