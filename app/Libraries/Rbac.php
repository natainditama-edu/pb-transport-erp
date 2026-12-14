<?php

namespace App\Libraries;

/**
 * Role-based access control.
 *
 * Permission codes are defined here (the catalogue the code checks); which role holds which code
 * is stored in role_permissions and edited from Settings > Roles. OWNER always has every permission.
 */
class Rbac
{
    public const SUPER_ROLE = 'OWNER';

    /**
     * Every permission the application checks, grouped by module for the role editor.
     *
     * @var array<string, list<string>>
     */
    public const PERMISSIONS = [
        'calendar'    => ['calendar.view', 'availability.view'],
        'sales'       => ['sales.view', 'sales.create', 'sales.cancel'],
        'procurement' => ['procurement.view', 'procurement.approve', 'procurement.receive', 'procurement.cancel'],
        'fleet'       => ['fleet.view', 'fleet.dispatch', 'fleet.return', 'fleet.maintenance'],
        'finance'     => ['finance.view', 'finance.verify_dp', 'finance.invoice', 'finance.pay_invoice', 'finance.settle_payable', 'finance.profit'],
        'accounting'  => ['accounting.view', 'accounting.manage'],
        'master'      => [
            'master.vehicles.view', 'master.vehicles.manage',
            'master.drivers.view', 'master.drivers.manage',
            'master.customers.view', 'master.customers.manage',
            'master.vendors.view', 'master.vendors.manage',
        ],
        'system'      => ['audit.view', 'search.use', 'users.manage', 'roles.manage'],
    ];

    /**
     * Starting permissions for the built-in roles, used only by the seeder.
     *
     * @var array<string, list<string>>
     */
    public const DEFAULT_GRANTS = [
        'OPERATIONAL_MANAGER' => [
            'calendar.view', 'availability.view',
            'sales.view', 'sales.create', 'sales.cancel',
            'procurement.view', 'procurement.approve', 'procurement.receive', 'procurement.cancel',
            'fleet.view', 'fleet.dispatch', 'fleet.return', 'fleet.maintenance',
            'finance.view', 'finance.profit',
            'accounting.view',
            'master.vehicles.view', 'master.vehicles.manage',
            'master.drivers.view', 'master.drivers.manage',
            'master.customers.view', 'master.customers.manage',
            'master.vendors.view', 'master.vendors.manage',
            'audit.view', 'search.use',
        ],
        'SALES_ADMIN' => [
            'calendar.view', 'availability.view',
            'sales.view', 'sales.create', 'sales.cancel',
            'procurement.view',
            'master.customers.view', 'master.customers.manage',
            'search.use',
        ],
        'FLEET_OFFICER' => [
            'calendar.view', 'availability.view',
            'sales.view',
            'procurement.view', 'procurement.receive',
            'fleet.view', 'fleet.dispatch', 'fleet.return', 'fleet.maintenance',
            'master.vehicles.view', 'master.drivers.view',
            'search.use',
        ],
        'FINANCE' => [
            'sales.view', 'sales.cancel',
            'procurement.view',
            'finance.view', 'finance.verify_dp', 'finance.invoice', 'finance.pay_invoice', 'finance.settle_payable', 'finance.profit',
            'accounting.view', 'accounting.manage',
            'master.customers.view', 'master.vendors.view',
            'search.use',
        ],
    ];

    /** @var array<string, list<string>> Permissions per role, loaded once per request. */
    private static array $cache = [];

    /**
     * @return list<string>
     */
    public static function allPermissions(): array
    {
        return array_merge(...array_values(self::PERMISSIONS));
    }

    public static function currentRole(): string
    {
        return (string) (session()->get('role_name') ?? '');
    }

    public static function can(string $permission, ?string $role = null): bool
    {
        $activeRole = $role ?? self::currentRole();
        if ($activeRole === '') {
            return false;
        }
        if ($activeRole === self::SUPER_ROLE) {
            return true;
        }

        return in_array($permission, self::permissionsFor($activeRole), true);
    }

    /**
     * @param list<string> $permissions
     */
    public static function canAny(array $permissions, ?string $role = null): bool
    {
        foreach ($permissions as $perm) {
            if (self::can($perm, $role)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return list<string>
     */
    public static function permissionsFor(string $role): array
    {
        if ($role === self::SUPER_ROLE) {
            return self::allPermissions();
        }

        if (! array_key_exists($role, self::$cache)) {
            $rows = db_connect()->table('role_permissions rp')
                ->select('p.code')
                ->join('roles r', 'r.id = rp.role_id')
                ->join('permissions p', 'p.id = rp.permission_id')
                ->where('r.role_name', $role)
                ->get()
                ->getResultArray();

            self::$cache[$role] = array_column($rows, 'code');
        }

        return self::$cache[$role];
    }

    public static function clearCache(): void
    {
        self::$cache = [];
    }

    public static function defaultMasterRoute(?string $role = null): ?string
    {
        if (self::can('master.vehicles.view', $role)) {
            return 'master/vehicles';
        }
        if (self::can('master.drivers.view', $role)) {
            return 'master/drivers';
        }
        if (self::can('master.customers.view', $role)) {
            return 'master/customers';
        }
        if (self::can('master.vendors.view', $role)) {
            return 'master/vendors';
        }
        if (self::can('audit.view', $role)) {
            return 'audit/logs';
        }

        return null;
    }

    /**
     * Translated label for built-in roles; custom roles show their code in title case
     * (WAREHOUSE_STAFF becomes "Warehouse Staff").
     */
    public static function roleLabel(?string $role = null): string
    {
        $key = ($role ?? self::currentRole()) ?: 'guest';
        $lookup = 'App.roles.' . $key;
        $label = lang($lookup);

        if ($label !== $lookup) {
            return $label;
        }

        return $key === 'guest' ? lang('App.roles.guest') : ucwords(strtolower(str_replace('_', ' ', $key)));
    }
}
