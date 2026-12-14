<?php

namespace App\Controllers;

class Locale extends BaseController
{
    public function switchLocale()
    {
        $lang = strtolower(trim((string) $this->request->getPost('locale')));
        if (! in_array($lang, ['id', 'en'], true)) {
            $lang = 'id';
        }

        session()->set('locale', $lang);

        $returnTo = trim((string) $this->request->getPost('return_to'));
        // Allow only relative internal paths to prevent open redirects.
        if ($returnTo === '' || str_contains($returnTo, '://') || str_starts_with($returnTo, '//')) {
            $returnTo = session()->get('is_logged_in') ? 'dashboard' : 'login';
        }

        return redirect()->to(base_url(ltrim($returnTo, '/')));
    }
}
