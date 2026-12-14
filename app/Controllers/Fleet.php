<?php

namespace App\Controllers;

use App\Models\DriverModel;
use App\Models\MaintenanceLogModel;
use App\Models\OdometerLogModel;
use App\Models\RentalOrderModel;
use App\Models\TripDispatchModel;
use App\Models\VehicleChecklistModel;
use App\Models\VehicleModel;
use App\Services\FleetService;
use DomainException;

class Fleet extends BaseController
{
    public function dispatches()
    {
        $status = trim((string) $this->request->getGet('status'));

        return view('fleet/dispatches', $this->viewData([
            'title'          => t('fleet.dispatches_title'),
            'dispatches'     => model(TripDispatchModel::class)->listWithRelations($status),
            'selectedStatus' => $status,
        ]));
    }

    public function createDispatch(int $orderId)
    {
        $orders = model(RentalOrderModel::class);
        $order  = $orders->findDetailWithCustomer($orderId);

        if (! $order) {
            return redirect()->to(base_url('sales/orders'))->with('error', t('sales.err_order_not_found'));
        }

        return view('fleet/create_dispatch', $this->viewData([
            'title'            => t('fleet.create_spk_title'),
            'order'            => $order,
            'items'            => $orders->getAllocatedItems($orderId),
            'fallbackVehicles' => model(VehicleModel::class)->listDispatchable(),
            'drivers'          => model(DriverModel::class)->listAvailable(),
        ]));
    }

    public function storeDispatch()
    {
        $this->normalizeNumericPost(['fuel_allowance', 'toll_parking_allowance', 'departure_odometer']);

        $error = $this->firstValidationError([
            'rental_order_id'        => 'required|is_natural_no_zero',
            'vehicle_id'             => 'required|is_natural_no_zero',
            'driver_id'              => 'permit_empty|is_natural_no_zero',
            'fuel_allowance'         => 'required|numeric|greater_than_equal_to[0]',
            'toll_parking_allowance' => 'required|numeric|greater_than_equal_to[0]',
            'departure_odometer'     => 'required|is_natural',
            'fuel_level'             => 'required|in_list[F,3/4,1/2,1/4,E]',
            'notes'                  => 'permit_empty|max_length[500]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        try {
            $dispatchId = (new FleetService())->issueDispatch([
                'rental_order_id'        => $this->request->getPost('rental_order_id'),
                'vehicle_id'             => $this->request->getPost('vehicle_id'),
                'driver_id'              => $this->request->getPost('driver_id'),
                'fuel_allowance'         => $this->request->getPost('fuel_allowance'),
                'toll_parking_allowance' => $this->request->getPost('toll_parking_allowance'),
                'departure_odometer'     => $this->request->getPost('departure_odometer'),
                'fuel_level'             => $this->request->getPost('fuel_level'),
                'body_condition_notes'   => $this->request->getPost('body_condition_notes'),
                'notes'                  => $this->request->getPost('notes'),
            ], $this->actorId());

            return redirect()->to(base_url('fleet/dispatches/show/' . $dispatchId))
                ->with('success', t('fleet.msg_spk_issued'));
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function showDispatch(int $id)
    {
        $dispatch = model(TripDispatchModel::class)->findDetailWithRelations($id);

        if (! $dispatch) {
            return redirect()->to(base_url('fleet/dispatches'))->with('error', t('fleet.err_spk_not_found'));
        }

        return view('fleet/dispatch_detail', $this->viewData([
            'title'      => t('fleet.spk_detail_prefix') . ' ' . $dispatch['dispatch_number'],
            'dispatch'   => $dispatch,
            'checklists' => model(VehicleChecklistModel::class)->listForDispatch($id),
        ]));
    }

    public function printSpk(int $id)
    {
        $dispatch = model(TripDispatchModel::class)->findDetailWithRelations($id);

        if (! $dispatch) {
            return redirect()->to(base_url('fleet/dispatches'))->with('error', t('fleet.err_spk_not_found'));
        }

        return view('fleet/print_spk', ['dispatch' => $dispatch]);
    }

    public function createChecklist(int $dispatchId)
    {
        $dispatch = model(TripDispatchModel::class)->findDetailWithRelations($dispatchId);

        if (! $dispatch) {
            return redirect()->to(base_url('fleet/dispatches'))->with('error', t('fleet.err_spk_not_found'));
        }
        if ($dispatch['status'] === 'Completed') {
            return redirect()->to(base_url('fleet/dispatches/show/' . $dispatchId))
                ->with('error', t('fleet.err_spk_completed'));
        }

        return view('fleet/checklist_form', $this->viewData([
            'title'        => t('fleet.return_title'),
            'dispatch'     => $dispatch,
            'depChecklist' => model(VehicleChecklistModel::class)->findDepartureChecklist($dispatchId),
        ]));
    }

    public function storeChecklist()
    {
        $this->normalizeNumericPost(['return_odometer']);

        $error = $this->firstValidationError([
            'trip_dispatch_id' => 'required|is_natural_no_zero',
            'return_odometer'  => 'required|is_natural',
            'fuel_level'       => 'required|in_list[F,3/4,1/2,1/4,E]',
            'body_condition'   => 'required|max_length[500]',
            'return_notes'     => 'permit_empty|max_length[255]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $dispatchId = (int) $this->request->getPost('trip_dispatch_id');

        try {
            $res = (new FleetService())->completeReturn([
                'trip_dispatch_id' => $dispatchId,
                'return_odometer'  => $this->request->getPost('return_odometer'),
                'fuel_level'       => $this->request->getPost('fuel_level'),
                'body_condition'   => $this->request->getPost('body_condition'),
                'return_notes'     => $this->request->getPost('return_notes'),
            ], $this->actorId());

            $msg = t('fleet.msg_return_saved');
            if ($res['maintenance_triggered']) {
                $msg .= ' ' . t('fleet.msg_auto_maint', [$res['km_since_service']]);
            }

            return redirect()->to(base_url('fleet/dispatches/show/' . $dispatchId))->with('success', $msg);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function maintenance()
    {
        $vehicles = model(VehicleModel::class);

        return view('fleet/maintenance', $this->viewData([
            'title'    => t('fleet.maint_title'),
            'logs'     => model(MaintenanceLogModel::class)->listAllWithVehicle(),
            'alerts'   => $vehicles->getUpcomingMaintenanceAlerts(),
            'vehicles' => $vehicles->listInternalActive(),
        ]));
    }

    public function storeMaintenance()
    {
        $this->normalizeNumericPost(['service_cost']);

        $error = $this->firstValidationError([
            'vehicle_id'    => 'required|is_natural_no_zero',
            'service_type'  => 'required|in_list[ROUTINE_5000KM,REPAIR,TIRE_REPLACEMENT]',
            'service_date'  => 'required|valid_date[Y-m-d]',
            'workshop_name' => 'required|max_length[100]',
            'service_cost'  => 'required|numeric|greater_than_equal_to[0]',
            'description'   => 'required|max_length[500]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        try {
            (new FleetService())->scheduleManualMaintenance([
                'vehicle_id'    => $this->request->getPost('vehicle_id'),
                'service_type'  => $this->request->getPost('service_type'),
                'service_date'  => $this->request->getPost('service_date'),
                'workshop_name' => $this->request->getPost('workshop_name'),
                'service_cost'  => $this->request->getPost('service_cost'),
                'description'   => $this->request->getPost('description'),
            ], $this->actorId());

            return redirect()->to(base_url('fleet/maintenance'))->with('success', t('fleet.msg_maint_scheduled'));
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function completeMaintenance(int $id)
    {
        $this->normalizeNumericPost(['service_cost']);

        try {
            (new FleetService())->completeMaintenance(
                $id,
                (float) ($this->request->getPost('service_cost') ?: 0),
                (string) ($this->request->getPost('workshop_name') ?: ''),
                $this->actorId()
            );

            return redirect()->to(base_url('fleet/maintenance'))
                ->with('success', t('fleet.msg_maint_completed'));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function odometer()
    {
        return view('fleet/odometer', $this->viewData([
            'title' => t('fleet.odo_log_title'),
            'logs'  => model(OdometerLogModel::class)->listAllWithRelations(),
        ]));
    }
}
