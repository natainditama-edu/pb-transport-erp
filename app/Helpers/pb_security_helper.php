<?php

use App\Filters\SecurityHeadersFilter;

if (! function_exists('csp_nonce')) {
  function csp_nonce(): string
  {
    return SecurityHeadersFilter::nonce();
  }
}
