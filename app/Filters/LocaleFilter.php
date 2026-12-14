<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class LocaleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $locale = (string) (session()->get('locale') ?? 'id');
        if (! in_array($locale, ['id', 'en'], true)) {
            $locale = 'id';
        }

        if ($request instanceof IncomingRequest) {
            $request->setLocale($locale);
        }
        Services::language()->setLocale($locale);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
