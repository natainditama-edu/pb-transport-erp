<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class SecurityHeadersFilter implements FilterInterface
{
  private static string $nonce = '';

  public static function nonce(): string
  {
    if (self::$nonce === '') {
      self::$nonce = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
    }

    return self::$nonce;
  }

  public function before(RequestInterface $request, $arguments = null)
  {
    self::$nonce = '';
    self::nonce();
  }

  public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
  {
    $nonce = self::nonce();

    $response->setHeader('X-Content-Type-Options', 'nosniff');
    $response->setHeader('X-Frame-Options', 'SAMEORIGIN');
    $response->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
    $response->setHeader('Cross-Origin-Opener-Policy', 'same-origin');
    $response->setHeader('Cross-Origin-Resource-Policy', 'same-origin');
    $response->setHeader('Cache-Control', 'no-store, max-age=0');

    // Inline style attributes carry layout tokens; scripts are limited to same origin plus nonce.
    $response->setHeader(
      'Content-Security-Policy',
      "default-src 'self'; "
        . "script-src 'self' 'nonce-{$nonce}'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' data: https://fonts.gstatic.com; "
        . "img-src 'self' data:; "
        . "connect-src 'self'; "
        . "form-action 'self'; "
        . "frame-ancestors 'self'; "
        . "base-uri 'self'; "
        . "object-src 'none'"
    );

    if (ENVIRONMENT === 'production') {
      $response->setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    return $response;
  }
}
