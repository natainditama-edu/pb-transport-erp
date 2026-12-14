<?php

namespace App\Controllers;

use App\Models\InvoiceModel;
use App\Models\PartnerPayableModel;
use App\Models\RentalOrderModel;
use App\Services\FinanceService;
use DomainException;

class Finance extends BaseController
{
    public function dpVerification()
    {
        // DP & upfront verification is consolidated directly into the Rental Contracts queue and Contract Detail.
        return redirect()->to(base_url('sales/orders?status=AWAITING_DP'));
    }

    public function verifyDp(int $orderId)
    {
        $this->normalizeNumericPost(['dp_amount']);

        $error = $this->firstValidationError([
            'payment_mode'      => 'permit_empty|in_list[DP_50,FULL_100,CUSTOM]',
            'dp_amount'         => 'permit_empty|numeric|greater_than[0]',
            'payment_reference' => 'permit_empty|max_length[60]',
        ]);
        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        try {
            $mode    = (string) ($this->request->getPost('payment_mode') ?: 'DP_50');
            $dpRaw   = $this->request->getPost('dp_amount');
            $dpInput = ($dpRaw !== null && $dpRaw !== '') ? (float) $dpRaw : null;

            $financeSvc = new FinanceService();
            $res = $financeSvc->verifyDownPayment(
                $orderId,
                $dpInput,
                (string) ($this->request->getPost('payment_reference') ?? ''),
                $this->actorId(),
                $mode
            );

            $msg = $res['is_paid_full'] ? t('finance.msg_paid_full_verified') : t('finance.msg_dp_verified');

            if ($res['is_paid_full'] && $this->request->getPost('auto_invoice') === '1' && can('finance.invoice')) {
                $financeSvc->createAndPostInvoice([
                    'rental_order_id' => $orderId,
                    'extra_charges'   => 0,
                    'discount'        => 0,
                    'due_date'        => date('Y-m-d'),
                ], $this->actorId());
                $msg .= ' ' . t('finance.msg_inv_auto_paid');
            }

            return $this->redirectToReturnOr('sales/orders/show/' . $orderId)->with('success', $msg);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function invoices()
    {
        $invoices = model(InvoiceModel::class);

        return view('finance/invoices', $this->viewData([
            'title'           => t('finance.inv_title'),
            'invoices'        => $invoices->listAllWithRelations(),
            'readyForInvoice' => can('finance.invoice') ? model(RentalOrderModel::class)->listReadyForInvoice() : [],
        ]));
    }

    public function createInvoice(int $orderId)
    {
        $order = model(RentalOrderModel::class)->findDetailWithCustomer($orderId);

        if (! $order) {
            return redirect()->to(base_url('finance/invoices'))->with('error', t('sales.err_order_not_found'));
        }

        $existing = model(InvoiceModel::class)->findLatestForOrder($orderId);
        if ($existing) {
            return redirect()->to(base_url('finance/invoices/show/' . $existing['id']));
        }

        return view('finance/create_invoice', $this->viewData([
            'title' => t('finance.create_inv_title') . ' ' . $order['order_number'],
            'order' => $order,
        ]));
    }

    public function storeInvoice()
    {
        $this->normalizeNumericPost(['extra_charges', 'discount']);

        $error = $this->firstValidationError([
            'rental_order_id'   => 'required|is_natural_no_zero',
            'extra_charges'     => 'permit_empty|numeric|greater_than_equal_to[0]',
            'discount'          => 'permit_empty|numeric|greater_than_equal_to[0]',
            'extra_description' => 'permit_empty|max_length[200]',
            'due_date'          => 'required|valid_date[Y-m-d]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        try {
            $invoiceId = (new FinanceService())->createAndPostInvoice([
                'rental_order_id'   => $this->request->getPost('rental_order_id'),
                'extra_charges'     => $this->request->getPost('extra_charges'),
                'extra_description' => $this->request->getPost('extra_description'),
                'discount'          => $this->request->getPost('discount'),
                'due_date'          => $this->request->getPost('due_date'),
            ], $this->actorId());

            $inv = model(InvoiceModel::class)->find($invoiceId);
            $msg = ($inv && ($inv['status'] ?? '') === 'PAID')
                ? t('finance.msg_inv_auto_paid')
                : t('finance.msg_inv_posted');

            return $this->redirectToReturnOr('finance/invoices/show/' . $invoiceId)->with('success', $msg);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function showInvoice(int $id)
    {
        $invoices = model(InvoiceModel::class);
        $invoice  = $invoices->findDetailWithReceivable($id);

        if (! $invoice) {
            return redirect()->to(base_url('finance/invoices'))->with('error', t('finance.err_inv_not_found'));
        }

        return view('finance/invoice_detail', $this->viewData([
            'title'   => t('finance.inv_detail_prefix') . ' ' . $invoice['invoice_number'],
            'invoice' => $invoice,
            'items'   => $invoices->getItems($id),
        ]));
    }

    public function payInvoice(int $id)
    {
        try {
            (new FinanceService())->payInvoice($id, $this->actorId());
            return $this->redirectToReturnOr('finance/invoices/show/' . $id)
                ->with('success', t('finance.msg_inv_paid'));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function printInvoice(int $id)
    {
        $invoices = model(InvoiceModel::class);
        $invoice  = $invoices->findDetailWithReceivable($id);

        if (! $invoice) {
            return redirect()->to(base_url('finance/invoices'))->with('error', t('finance.err_inv_not_found'));
        }

        return view('finance/print_invoice', [
            'invoice'    => $invoice,
            'items'      => $invoices->getItems($id),
            'signerName' => (string) (session()->get('full_name') ?: t('finance.finance_officer_sign')),
        ]);
    }

    public function payables()
    {
        return view('finance/payables', $this->viewData([
            'title'    => t('finance.payables_title'),
            'payables' => model(PartnerPayableModel::class)->listAllWithRelations(),
        ]));
    }

    public function settlePayable(int $id)
    {
        $error = $this->firstValidationError([
            'transfer_ref' => 'permit_empty|max_length[60]',
        ]);
        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        try {
            (new FinanceService())->settlePartnerPayable(
                $id,
                (string) ($this->request->getPost('transfer_ref') ?? ''),
                $this->actorId()
            );

            return $this->redirectToReturnOr('finance/payables')
                ->with('success', t('finance.msg_ap_settled'));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function profit()
    {
        $orders = model(RentalOrderModel::class)->listProfitability();

        $revenue = $partner = $driver = 0.0;
        foreach ($orders as $row) {
            $revenue += (float) $row['total_amount'];
            $partner += (float) $row['partner_cost'];
            $driver  += (float) $row['driver_advance'];
        }

        return view('finance/profit', $this->viewData([
            'title'              => t('finance.profit_title'),
            'orders'             => $orders,
            'totalRevenue'       => $revenue,
            'totalPartnerCost'   => $partner,
            'totalDriverAdvance' => $driver,
            'totalNetProfit'     => $revenue - $partner - $driver,
        ]));
    }
}
