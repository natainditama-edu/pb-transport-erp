<?php

use App\Filters\SecurityHeadersFilter;

if (! function_exists('csp_nonce')) {
  function csp_nonce(): string
  {
    return SecurityHeadersFilter::nonce();
  }
}

if (! function_exists('asset_url')) {
  /**
   * Public asset URL with the file's modification time as ?v=, so browsers fetch a new copy after every deploy
   * even when the server caches static files for days.
   */
  function asset_url(string $path): string
  {
    $path = ltrim($path, '/');
    $file = FCPATH . $path;
    $version = is_file($file) ? (string) filemtime($file) : '';

    return base_url($path) . ($version !== '' ? '?v=' . $version : '');
  }
}

if (! function_exists('audit_value')) {
  /**
   * Readable text for one audit-log value: "-" when absent, true/false for booleans, compact JSON for lists.
   */
  function audit_value(mixed $value): string
  {
    return match (true) {
      $value === null, $value === '' => '-',
      is_bool($value)                => $value ? 'true' : 'false',
      is_array($value)               => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
      default                        => (string) $value,
    };
  }
}
