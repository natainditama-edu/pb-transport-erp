<?php

namespace App\Controllers;

use App\Models\CustomerModel;
use App\Models\InvoiceModel;
use App\Models\PartnerPoModel;
use App\Models\PartnerVendorModel;
use App\Models\RentalOrderModel;
use App\Models\TripDispatchModel;
use App\Models\VehicleCategoryModel;
use App\Services\RentalService;
use DomainException;

class Sales extends BaseController
{
    public function orders()
    {
        $status = trim((string) $this->request->getGet('status'));

        return view('sales/orders', $this->viewData([
            'title'          => t('sales.orders_title'),
            'orders'         => model(RentalOrderModel::class)->listWithCustomer($status),
            'selectedStatus' => $status,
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
            $prefillEnd .= 'T18:00';
        }

        return view('sales/create_order', $this->viewData([
            'title'        => t('sales.create_title'),
            'customers'    => model(CustomerModel::class)->listActiveOrderedByName(),
            'categories'   => model(VehicleCategoryModel::class)->listAllOrdered(),
            'vendors'      => model(PartnerVendorModel::class)->listAllActive(),
            'prefillStart' => $prefillStart ?: date('Y-m-d\TH:i', strtotime('+1 day 08:00')),
            'prefillEnd'   => $prefillEnd ?: date('Y-m-d\TH:i', strtotime('+4 days 18:00')),
        ]));
    }

    public function storeOrder()
    {
        $this->normalizeNumericPost(['requested_qty', 'daily_rate']);

        $post = (array) $this->request->getPost();
        foreach (['start_datetime', 'end_datetime'] as $dtField) {
            if (! empty($post[$dtField]) && is_string($post[$dtField])) {
                $norm = substr(str_replace('T', ' ', trim($post[$dtField])), 0, 16);
                $post[$dtField] = $norm;
            }
        }
        $_POST = $post;
        $this->request->setGlobal('post', $post);

        $error = $this->firstValidationError([
            'customer_id'    => 'required|is_natural_no_zero',
            'service_type'   => 'required|in_list[DENGAN_SUPIR,LEPAS_KUNCI]',
            'category_id'    => 'required|is_natural_no_zero',
            'requested_qty'  => 'required|is_natural_no_zero|less_than_equal_to[25]',
            'daily_rate'     => 'required|numeric|greater_than[0]',
            'start_datetime' => 'required|valid_date[Y-m-d H:i]',
            'end_datetime'   => 'required|valid_date[Y-m-d H:i]',
            'notes'          => 'permit_empty|max_length[500]',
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
                'daily_rate'        => $this->request->getPost('daily_rate'),
                'partner_vendor_id' => $this->request->getPost('partner_vendor_id'),
                'notes'             => $this->request->getPost('notes'),
            ], $this->actorId());

            $msg = t('sales.msg_order_saved', [$result['order_number']]);
            if ($result['shortage_qty'] > 0 && $result['po_number']) {
                $msg .= ' ' . t('sales.msg_po_drafted', [$result['shortage_qty'], $result['po_number']]);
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

        return view('sales/order_detail', $this->viewData([
            'title'      => t('sales.detail_title_prefix') . ' ' . $order['order_number'],
            'order'      => $order,
            'items'      => $orders->getAllocatedItems($id),
            'po'         => can('procurement.view') ? model(PartnerPoModel::class)->findLatestForOrder($id) : null,
            'dispatches' => can('fleet.view') ? model(TripDispatchModel::class)->listForOrder($id) : [],
            'invoice'    => can('finance.view') ? model(InvoiceModel::class)->findLatestForOrder($id) : null,
        ]));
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
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d', strtotime('+3 days')));

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $startDate = date('Y-m-d');
            $endDate   = date('Y-m-d', strtotime('+3 days'));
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
