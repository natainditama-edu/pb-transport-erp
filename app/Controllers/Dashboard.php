<?php

namespace App\Controllers;

use App\Libraries\Rbac;
use App\Models\AccountModel;
use App\Models\DriverModel;
use App\Models\InvoiceModel;
use App\Models\PartnerPayableModel;
use App\Models\RentalOrderModel;
use App\Models\TripDispatchModel;
use App\Models\VehicleModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $role   = Rbac::currentRole();
        $orders = model(RentalOrderModel::class);

        $showFleet   = can_any(['availability.view', 'fleet.view']);
        $showFinance = can_any(['finance.view', 'accounting.view']);
        $showAlerts  = can('fleet.maintenance');

        $data = [
            'title'             => t('dashboard.title'),
            'roleHeadline'      => $this->headlineFor($role),
            'actionOrders'      => $orders->listActionQueueForRole($role),
            'showFleet'         => $showFleet,
            'showFinance'       => $showFinance,
            'showAlerts'        => $showAlerts,
            'fleetStats'        => ['total' => 0, 'available' => 0, 'reserved' => 0, 'in_trip' => 0, 'maintenance' => 0],
            'byCategory'        => [],
            'driversAvailable'  => 0,
            'driversTotal'      => 0,
            'activeTripsCount'  => model(TripDispatchModel::class)->countActiveTrips(),
            'pendingDpCount'    => $orders->countPendingDp(),
            'maintenanceAlerts' => [],
            'openReceivables'   => 0.0,
            'openPayables'      => 0.0,
            'cashAndBank'       => 0.0,
            'netMargin'         => null,
            'financeChart'      => ['labels' => [], 'revenue' => [], 'expense' => [], 'net' => []],
            'fleetChart'        => ['labels' => [], 'ready' => [], 'busy' => []],
        ];

        // Load fleet readiness both for operational roles and for the secondary executive chart.
        $vehicles = model(VehicleModel::class);
        [$fleetStats, $byCategory] = $this->summarizeFleet($vehicles->getRealtimeFleetStatus());
        if ($showFleet) {
            $data['fleetStats'] = $fleetStats;
            $data['byCategory'] = $byCategory;

            $driverCounts = model(DriverModel::class)->getAvailabilityCounts();
            $data['driversAvailable'] = $driverCounts['available'];
            $data['driversTotal']     = $driverCounts['total'];

            $catLabels = $catReady = $catBusy = [];
            foreach ($byCategory as $catName => $counts) {
                $catLabels[] = $catName;
                $catReady[]  = (int) $counts['ready'];
                $catBusy[]   = max(0, (int) $counts['total'] - (int) $counts['ready']);
            }
            $data['fleetChart'] = [
                'labels' => $catLabels,
                'ready'  => $catReady,
                'busy'   => $catBusy,
            ];
        }

        if ($showAlerts) {
            $data['maintenanceAlerts'] = $vehicles->getUpcomingMaintenanceAlerts();
        }

        if ($showFinance) {
            $accounts = model(AccountModel::class);
            $statements = $accounts->getFinancialStatements();
            $data['openReceivables'] = model(InvoiceModel::class)->sumOpenReceivables();
            $data['openPayables']    = model(PartnerPayableModel::class)->sumOpenPayables();
            $data['cashAndBank']     = (float) $statements['cashAndBank'];
            $data['financeChart']    = $accounts->getMonthlyPerformanceSeries();
            if (can_any(['finance.profit', 'accounting.view'])) {
                $data['netMargin'] = (float) $statements['netIncome'];
            }
        }

        return view('dashboard/index', $this->viewData($data));
    }

    private function headlineFor(string $role): string
    {
        return match ($role) {
            'SALES_ADMIN'         => t('dashboard.headline_sales'),
            'FLEET_OFFICER'       => t('dashboard.headline_fleet'),
            'FINANCE'             => t('dashboard.headline_finance'),
            'OPERATIONAL_MANAGER' => t('dashboard.headline_manager'),
            default               => t('dashboard.headline_owner'),
        };
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{0: array<string, int>, 1: array<string, array<string, int>>}
     */
    private function summarizeFleet(array $rows): array
    {
        $stats = ['total' => count($rows), 'available' => 0, 'reserved' => 0, 'in_trip' => 0, 'maintenance' => 0];
        $byCategory = [];

        foreach ($rows as $row) {
            $status = (string) $row['operational_status'];
            $key = match ($status) {
                'AVAILABLE'   => 'available',
                'RESERVED'    => 'reserved',
                'IN_TRIP'     => 'in_trip',
                'MAINTENANCE' => 'maintenance',
                default       => null,
            };
            if ($key !== null) {
                $stats[$key]++;
            }

            $cat = (string) $row['category_name'];
            $byCategory[$cat] ??= ['ready' => 0, 'total' => 0];
            $byCategory[$cat]['total']++;
            if ($status === 'AVAILABLE') {
                $byCategory[$cat]['ready']++;
            }
        }

        return [$stats, $byCategory];
    }
}
