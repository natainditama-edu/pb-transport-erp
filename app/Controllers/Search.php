<?php

namespace App\Controllers;

use App\Models\CustomerModel;
use App\Models\RentalOrderModel;
use App\Models\VehicleModel;

class Search extends BaseController
{
    public function index()
    {
        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 60);

        $orders = $vehicles = $customers = [];

        if ($q !== '') {
            if (can('sales.view')) {
                $orders = model(RentalOrderModel::class)->searchKeyword($q);
            }
            if (can('master.vehicles.view') || can('availability.view')) {
                $vehicles = model(VehicleModel::class)->searchKeyword($q);
            }
            if (can('master.customers.view')) {
                $customers = model(CustomerModel::class)->searchKeyword($q);
            }
        }

        return view('search/results', $this->viewData([
            'title'       => t('search.title'),
            'searchQuery' => $q,
            'orders'      => $orders,
            'vehicles'    => $vehicles,
            'customers'   => $customers,
        ]));
    }
}
