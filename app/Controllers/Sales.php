<?php

namespace App\Controllers;

use App\Models\CustomerModel;
use App\Models\DriverModel;
use App\Models\InvoiceModel;
use App\Models\PartnerPayableModel;
use App\Models\PartnerPoModel;
use App\Models\PartnerVendorModel;
use App\Models\RentalOrderModel;
use App\Models\TripDispatchModel;
use App\Models\VehicleCategoryModel;
use App\Models\VehicleChecklistModel;
use App\Models\VehicleModel;
use App\Services\FinanceService;
use App\Services\RentalService;
use DomainException;

class Sales extends BaseController
{
    public function orders()
    {
        $status = trim((string) $this->request->getGet('status'));
        $orders = model(RentalOrderModel::class);

        return view('sales/orders', $this->viewData([
            'title'          => t('sales.orders_title'),
            'orders'         => $orders->listWithCustomer($status),
            'selectedStatus' => $status,
            'pendingDpCount' => $orders->countPendingDp(),
        ]));
    }

    public function createOrder()
    {
        $prefillStart = (string) ($this->request->getGet('start') ?: '');
        $prefillEnd   = (string) ($this->request->getGet('end') ?: '');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $prefillStart)) {
            $prefillStart .= 'T08:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $prefillEnd)) {
            $prefillEnd .= 'T20:00';
        }

        return view('sales/create_order', $this->viewData([
            'title'        => t('sales.create_title'),
            'customers'    => model(CustomerModel::class)->listActiveOrderedByName(),
            'categories'   => model(VehicleCategoryModel::class)->listAllWithVehicleCounts(),
            'vendors'      => model(PartnerVendorModel::class)->listAllActive(),
            'prefillCustomerId' => (int) $this->request->getGet('customer_id'),
            'prefillStart' => $prefillStart ?: date('Y-m-d\TH:i', strtotime('+1 day 08:00')),
            'prefillEnd'   => $prefillEnd ?: date('Y-m-d\TH:i', strtotime('+1 day 20:00')),
        ]));
    }

    public function storeOrder()
    {
        $this->normalizeNumericPost(['requested_qty', 'hourly_rate']);

        $post = (array) $this->request->getPost();
        foreach (['start_datetime', 'end_datetime'] as $dtField) {
            if (! empty($post[$dtField]) && is_string($post[$dtField])) {
                $post[$dtField] = substr(str_replace('T', ' ', trim($post[$dtField])), 0, 16);
            }
        }
        $_POST = $post;
        $this->request->setGlobal('post', $post);

        $error = $this->firstValidationError([
            'customer_id'          => 'required|is_natural_no_zero',
            'service_type'         => 'required|in_list[WITH_DRIVER,SELF_DRIVE]',
            'category_id'          => 'required|is_natural_no_zero',
            'requested_qty'        => 'required|is_natural_no_zero|less_than_equal_to[25]',
            'hourly_rate'          => 'required|numeric|greater_than[0]',
            'start_datetime'       => 'required|valid_date[Y-m-d H:i]',
            'end_datetime'         => 'required|valid_date[Y-m-d H:i]',
            'initial_payment_mode' => 'permit_empty|in_list[NONE,DP_50,FULL_100]',
            'payment_reference'    => 'permit_empty|max_length[60]',
            'notes'                => 'permit_empty|max_length[500]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        try {
            $result = (new RentalService())->createOrder([
                'customer_id'       => $this->request->getPost('customer_id'),
                'service_type'      => $this->request->getPost('service_type'),
                'start_datetime'    => $this->request->getPost('start_datetime'),
                'end_datetime'      => $this->request->getPost('end_datetime'),
                'category_id'       => $this->request->getPost('category_id'),
                'requested_qty'     => $this->request->getPost('requested_qty'),
                'hourly_rate'       => $this->request->getPost('hourly_rate'),
                'partner_vendor_id' => $this->request->getPost('partner_vendor_id'),
                'notes'             => $this->request->getPost('notes'),
            ], $this->actorId());

            $msg = t('sales.msg_order_saved', [$result['order_number']]);
            if ($result['shortage_qty'] > 0 && $result['po_number']) {
                $msg .= ' ' . t('sales.msg_po_drafted', [$result['shortage_qty'], $result['po_number']]);
            }

            $payMode = strtoupper(trim((string) $this->request->getPost('initial_payment_mode')));
            if (can('finance.verify_dp') && in_array($payMode, ['DP_50', 'FULL_100'], true)) {
                $payRef = trim((string) $this->request->getPost('payment_reference')) ?: ('BCA-' . date('mdHi'));
                $dpRes  = (new FinanceService())->verifyDownPayment(
                    $result['order_id'],
                    null,
                    $payRef,
                    $this->actorId(),
                    $payMode
                );
                $msg .= ' ' . ($dpRes['is_paid_full'] ? t('finance.msg_paid_full_verified') : t('finance.msg_dp_verified'));
            }

            return redirect()->to(base_url('sales/orders/show/' . $result['order_id']))->with('success', $msg);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function showOrder(int $id)
    {
        $orders = model(RentalOrderModel::class);
        $order  = $orders->findDetailWithCustomer($id);

        if (! $order) {
            return redirect()->to(base_url('sales/orders'))->with('error', t('sales.err_order_not_found'));
        }

        $items      = $orders->getAllocatedItems($id);
        $po         = can('procurement.view') ? model(PartnerPoModel::class)->findLatestForOrder($id) : null;
        $payable    = ($po && can('finance.view')) ? model(PartnerPayableModel::class)->findByPoId((int) $po['id']) : null;
        $dispatches = can_any(['sales.view', 'fleet.view']) ? model(TripDispatchModel::class)->listForOrder($id) : [];
        $invoice    = can_any(['sales.view', 'finance.view']) ? model(InvoiceModel::class)->findLatestForOrder($id) : null;

        $activeSpk = null;
        foreach ($dispatches as $d) {
            if ($d['status'] === 'ISSUED') {
                $activeSpk = $d;
                break;
            }
        }

        $dispatchVehicles = [];
        $availableDrivers = [];
        if (can('fleet.dispatch') && in_array($order['status'], ['CONFIRMED', 'IN_TRIP'], true)) {
            $dispatchedVehicleIds = array_map(static fn(array $d): int => (int) $d['vehicle_id'], $dispatches);
            foreach ($items as $it) {
                if (! empty($it['vehicle_id']) && ! in_array((int) $it['vehicle_id'], $dispatchedVehicleIds, true)) {
                    $dispatchVehicles[(int) $it['vehicle_id']] = [
                        'id'               => (int) $it['vehicle_id'],
                        'police_number'    => $it['police_number'],
                        'label'            => $it['police_number'] . ' · ' . $it['brand'] . ' ' . $it['model'],
                        'current_odometer' => (int) $it['current_odometer'],
                    ];
                }
            }
            if (empty($dispatchVehicles) && count($dispatches) < count($items)) {
                foreach (model(VehicleModel::class)->listDispatchable() as $fv) {
                    if (! in_array((int) $fv['id'], $dispatchedVehicleIds, true)) {
                        $dispatchVehicles[(int) $fv['id']] = [
                            'id'               => (int) $fv['id'],
                            'police_number'    => $fv['police_number'],
                            'label'            => $fv['police_number'] . ' · ' . $fv['brand'] . ' ' . $fv['model'],
                            'current_odometer' => (int) $fv['current_odometer'],
                        ];
                    }
                }
            }
            $availableDrivers = model(DriverModel::class)->listAvailable();
        }

        $activeSpkDepChecklist = null;
        if ($activeSpk && can('fleet.return')) {
            $activeSpkDepChecklist = model(VehicleChecklistModel::class)->findDepartureChecklist((int) $activeSpk['id']);
        }

        return view('sales/order_detail', $this->viewData([
            'title'                 => t('sales.detail_title_prefix') . ' ' . $order['order_number'],
            'order'                 => $order,
            'items'                 => $items,
            'po'                    => $po,
            'payable'               => $payable,
            'dispatches'            => $dispatches,
            'invoice'               => $invoice,
            'activeSpk'             => $activeSpk,
            'dispatchVehicles'      => array_values($dispatchVehicles),
            'availableDrivers'      => $availableDrivers,
            'activeSpkDepChecklist' => $activeSpkDepChecklist,
        ]));
    }

    public function cancelOrder(int $id)
    {
        $error = $this->firstValidationError([
            'cancel_reason'  => 'required|max_length[255]',
            'dp_disposition' => 'permit_empty|in_list[REFUND,FORFEIT]',
        ]);
        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        try {
            (new RentalService())->cancelOrder(
                $id,
                (string) $this->request->getPost('cancel_reason'),
                (string) ($this->request->getPost('dp_disposition') ?: 'REFUND'),
                $this->actorId()
            );

            return redirect()->to(base_url('sales/orders/show/' . $id))
                ->with('success', t('sales.msg_order_cancelled'));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function printAgreement(int $id)
    {
        $orders = model(RentalOrderModel::class);
        $order  = $orders->findDetailWithCustomer($id);

        if (! $order) {
            return redirect()->to(base_url('sales/orders'))->with('error', t('sales.err_order_not_found'));
        }

        return view('sales/print_agreement', [
            'order' => $order,
            'items' => $orders->getAllocatedItems($id),
        ]);
    }

    public function availability()
    {
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-m-d'));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d', strtotime('+2 days')));

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $startDate = date('Y-m-d');
            $endDate   = date('Y-m-d', strtotime('+2 days'));
        }
        if (strtotime($endDate) < strtotime($startDate)) {
            $endDate = $startDate;
        }

        return view('sales/availability', $this->viewData([
            'title'     => t('sales.avail_title'),
            'startDate' => $startDate,
            'endDate'   => $endDate,
            'vehicles'  => (new RentalService())->getInternalFleetAvailability($startDate . ' 00:00:00', $endDate . ' 23:59:59'),
        ]));
    }
}
