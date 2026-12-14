<?php

namespace App\Controllers;

use App\Models\PartnerPayableModel;
use App\Models\PartnerVendorModel;
use App\Models\PartnerPoModel;
use App\Services\RentalService;
use DomainException;

class Procurement extends BaseController
{
    public function orders()
    {
        $status = trim((string) $this->request->getGet('status'));

        return view('procurement/orders', $this->viewData([
            'title'          => t('procurement.title'),
            'pos'            => model(PartnerPoModel::class)->listWithRelations($status),
            'selectedStatus' => $status,
        ]));
    }

    public function show(int $id)
    {
        $pos = model(PartnerPoModel::class);
        $po  = $pos->findDetailWithVendor($id);

        if (! $po) {
            return redirect()->to(base_url('procurement/orders'))->with('error', t('procurement.err_po_not_found'));
        }

        return view('procurement/order_detail', $this->viewData([
            'title'   => t('procurement.detail_title_prefix') . ' ' . $po['po_number'],
            'po'      => $po,
            'items'   => $pos->getItemsWithCategory($id),
            'payable' => can('finance.view') ? model(PartnerPayableModel::class)->findByPoId($id) : null,
            'vendors' => model(PartnerVendorModel::class)->listAllActive(),
        ]));
    }

    public function approve(int $id)
    {
        try {
            (new RentalService())->approvePartnerPo($id, $this->actorId());
            return $this->redirectToReturnOr('procurement/orders/show/' . $id)
                ->with('success', t('procurement.msg_po_approved'));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function receive(int $id)
    {
        $error = $this->firstValidationError([
            'police_number'            => 'required|max_length[15]',
            'physical_condition_notes' => 'permit_empty|max_length[255]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        try {
            (new RentalService())->receivePartnerUnit(
                $id,
                (string) $this->request->getPost('police_number'),
                (string) $this->request->getPost('physical_condition_notes'),
                $this->actorId()
            );

            return $this->redirectToReturnOr('procurement/orders/show/' . $id)
                ->with('success', t('procurement.msg_unit_received'));
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function cancel(int $id)
    {
        $error = $this->firstValidationError([
            'cancel_reason'         => 'required|max_length[255]',
            'replacement_vendor_id' => 'permit_empty|is_natural_no_zero',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $vendorId = (int) $this->request->getPost('replacement_vendor_id');

        try {
            $newPoId = (new RentalService())->cancelPartnerPo(
                $id,
                (string) $this->request->getPost('cancel_reason'),
                $vendorId > 0 ? $vendorId : null,
                $this->actorId()
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        if ($newPoId !== null) {
            return redirect()->to(base_url('procurement/orders/show/' . $newPoId))
                ->with('success', t('procurement.msg_po_replaced'));
        }

        return redirect()->to(base_url('procurement/orders/show/' . $id))
            ->with('success', t('procurement.msg_po_cancelled'));
    }
}
