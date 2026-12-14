<?php

use App\Libraries\Rbac;

if (! function_exists('can')) {
  function can(string $permission): bool
  {
    return Rbac::can($permission);
  }
}

if (! function_exists('can_any')) {
  /**
   * @param list<string> $permissions
   */
  function can_any(array $permissions): bool
  {
    return Rbac::canAny($permissions);
  }
}

if (! function_exists('role_label')) {
  function role_label(?string $role = null): string
  {
    return Rbac::roleLabel($role);
  }
}
