<?php

namespace App\Libraries;

class Rbac
{
    /**
     * Role-to-permission mapping aligned with roles in pb_transport_erp_schema.sql.
     *
     * @var array<string, list<string>>
     */
    private const MATRIX = [
        'OWNER' => ['*'],
        'OPERATIONAL_MANAGER' => [
            'calendar.view',
            'sales.view',
            'sales.create',
            'sales.cancel',
            'availability.view',
            'procurement.view',
            'procurement.approve',
            'procurement.receive',
            'fleet.view',
            'fleet.dispatch',
            'fleet.return',
            'fleet.maintenance',
            'finance.view',
            'finance.profit',
            'accounting.view',
            'master.vehicles.view',
            'master.vehicles.manage',
            'master.drivers.view',
            'master.drivers.manage',
            'master.customers.view',
            'master.customers.manage',
            'master.vendors.view',
            'master.vendors.manage',
            'audit.view',
            'search.use',
        ],
        'SALES_ADMIN' => [
            'calendar.view',
            'sales.view',
            'sales.create',
            'sales.cancel',
            'availability.view',
            'procurement.view',
            'master.customers.view',
            'master.customers.manage',
            'search.use',
        ],
        'FLEET_OFFICER' => [
            'calendar.view',
            'sales.view',
            'availability.view',
            'procurement.view',
            'procurement.receive',
            'fleet.view',
            'fleet.dispatch',
            'fleet.return',
            'fleet.maintenance',
            'master.vehicles.view',
            'master.drivers.view',
            'search.use',
        ],
        'FINANCE' => [
            'sales.view',
            'sales.cancel',
            'procurement.view',
            'finance.view',
            'finance.verify_dp',
            'finance.invoice',
            'finance.pay_invoice',
            'finance.settle_payable',
            'finance.profit',
            'accounting.view',
            'accounting.manage',
            'master.customers.view',
            'master.vendors.view',
            'search.use',
        ],
    ];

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

        $granted = self::MATRIX[$activeRole] ?? [];
        if (in_array('*', $granted, true)) {
            return true;
        }

        return in_array($permission, $granted, true);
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

    public static function roleLabel(?string $role = null): string
    {
        $key = ($role ?? self::currentRole()) ?: 'guest';
        $lookup = 'App.roles.' . $key;
        $label = lang($lookup);

        return $label === $lookup ? lang('App.roles.guest') : $label;
    }
}
