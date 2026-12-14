<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\CustomerModel;
use App\Models\DriverModel;
use App\Models\PartnerVendorModel;
use App\Models\VehicleCategoryModel;
use App\Models\VehicleModel;
use App\Libraries\IdentityPhotoStorage;
use App\Services\CustomerService;
use DomainException;

class Master extends BaseController
{
    public function categories()
    {
        return view('master/categories', $this->viewData([
            'title'      => t('master.categories_title'),
            'categories' => model(VehicleCategoryModel::class)->listAllWithVehicleCounts(),
        ]));
    }

    public function storeCategory()
    {
        $this->normalizeNumericPost(['seat_capacity', 'base_hourly_rate']);

        $error = $this->firstValidationError([
            'category_name'    => 'required|max_length[50]',
            'seat_capacity'    => 'required|is_natural_no_zero|less_than_equal_to[60]',
            'base_hourly_rate' => 'required|numeric|greater_than[0]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $categories = model(VehicleCategoryModel::class);
        $name       = trim((string) $this->request->getPost('category_name'));
        if ($categories->where('category_name', $name)->first()) {
            return redirect()->back()->withInput()->with('error', t('master.err_category_exists', [$name]));
        }

        $created = $categories->createCategory($this->request->getPost());
        ActivityLogModel::record('CREATE_CATEGORY', 'vehicle_categories', $created['id'], null, ['category_name' => $created['category_name']]);

        return redirect()->to(base_url('master/categories'))
            ->with('success', t('master.msg_category_added', [$created['category_name']]));
    }

    public function updateCategory(int $id)
    {
        $this->normalizeNumericPost(['seat_capacity', 'base_hourly_rate']);

        $categories = model(VehicleCategoryModel::class);
        $existing   = $categories->find($id);
        if (! $existing) {
            return redirect()->to(base_url('master/categories'))->with('error', t('sales.err_invalid_category'));
        }

        $error = $this->firstValidationError([
            'category_name'    => 'required|max_length[50]',
            'seat_capacity'    => 'required|is_natural_no_zero|less_than_equal_to[60]',
            'base_hourly_rate' => 'required|numeric|greater_than[0]',
        ]);
        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        $name = trim((string) $this->request->getPost('category_name'));
        $dup  = $categories->where('category_name', $name)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->with('error', t('master.err_category_exists', [$name]));
        }

        $updated = $categories->updateCategoryData($id, $this->request->getPost(), $existing);
        ActivityLogModel::record('UPDATE_CATEGORY', 'vehicle_categories', $id, $existing, $updated);

        return redirect()->to(base_url('master/categories'))
            ->with('success', t('master.msg_category_updated', [$updated['category_name']]));
    }

    public function vehicles()
    {
        return view('master/vehicles', $this->viewData([
            'title'      => t('master.vehicles_title'),
            'vehicles'   => model(VehicleModel::class)->listAllWithCategory(),
            'categories' => model(VehicleCategoryModel::class)->listAllOrdered(),
        ]));
    }

    public function storeVehicle()
    {
        $this->normalizeNumericPost(['year', 'current_odometer']);

        $error = $this->firstValidationError([
            'police_number'    => 'required|max_length[15]',
            'category_id'      => 'required|is_natural_no_zero',
            'brand'            => 'required|max_length[50]',
            'model'            => 'required|max_length[50]',
            'year'             => 'required|is_natural_no_zero|greater_than_equal_to[1990]|less_than_equal_to[2100]',
            'transmission'     => 'required|in_list[MANUAL,AUTOMATIC]',
            'fuel_type'        => 'required|in_list[GASOLINE,DIESEL]',
            'current_odometer' => 'required|is_natural',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $vehicles = model(VehicleModel::class);
        $plate    = strtoupper(trim((string) $this->request->getPost('police_number')));
        if ($vehicles->withDeleted()->where('police_number', $plate)->first()) {
            return redirect()->back()->withInput()->with('error', t('master.err_plate_exists', [$plate]));
        }

        $created = $vehicles->createInternalVehicle($this->request->getPost());
        ActivityLogModel::record('CREATE_VEHICLE', 'vehicles', $created['id'], null, ['police_number' => $created['police_number']]);

        return redirect()->to(base_url('master/vehicles'))
            ->with('success', t('master.msg_vehicle_added', [$created['police_number']]));
    }

    public function updateVehicle(int $id)
    {
        $this->normalizeNumericPost(['year']);

        $vehicles = model(VehicleModel::class);
        $existing = $vehicles->find($id);
        if (! $existing) {
            return redirect()->to(base_url('master/vehicles'))->with('error', t('master.err_veh_not_found'));
        }

        $error = $this->firstValidationError([
            'police_number' => 'required|max_length[15]',
            'category_id'   => 'required|is_natural_no_zero',
            'brand'         => 'required|max_length[50]',
            'model'         => 'required|max_length[50]',
            'year'          => 'required|is_natural_no_zero',
            'transmission'  => 'required|in_list[MANUAL,AUTOMATIC]',
            'status'        => 'required|in_list[AVAILABLE,RESERVED,IN_TRIP,MAINTENANCE]',
        ]);
        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        $updated = $vehicles->updateVehicleData($id, $this->request->getPost(), $existing);
        ActivityLogModel::record('UPDATE_VEHICLE', 'vehicles', $id, ['status' => $existing['status']], ['status' => $updated['status']]);

        return redirect()->to(base_url('master/vehicles'))
            ->with('success', t('master.msg_vehicle_updated', [$updated['police_number']]));
    }

    public function drivers()
    {
        $filter  = strtoupper(trim((string) $this->request->getGet('filter')));
        $drivers = model(DriverModel::class);

        return view('master/drivers', $this->viewData([
            'title'          => t('master.drivers_title'),
            'drivers'        => $drivers->listFiltered($filter),
            'selectedFilter' => $filter,
            'counts'         => $drivers->getAvailabilityCounts(),
        ]));
    }

    public function storeDriver()
    {
        $error = $this->firstValidationError([
            'driver_type'  => 'required|in_list[PERMANENT,FREELANCE]',
            'full_name'    => 'required|max_length[100]',
            'phone_number' => 'required|max_length[20]',
            'sim_number'   => 'required|max_length[30]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $created = model(DriverModel::class)->registerDriver($this->request->getPost());
        ActivityLogModel::record('CREATE_DRIVER', 'drivers', $created['id'], null, ['driver_code' => $created['driver_code']]);

        return redirect()->to(base_url('master/drivers'))->with('success', t('master.msg_driver_added', [$created['driver_code']]));
    }

    public function updateDriver(int $id)
    {
        $drivers  = model(DriverModel::class);
        $existing = $drivers->find($id);
        if (! $existing) {
            return redirect()->to(base_url('master/drivers'))->with('error', t('master.err_drv_not_found'));
        }

        $error = $this->firstValidationError([
            'driver_type'  => 'required|in_list[PERMANENT,FREELANCE]',
            'full_name'    => 'required|max_length[100]',
            'phone_number' => 'required|max_length[20]',
            'sim_number'   => 'required|max_length[30]',
            'status'       => 'required|in_list[AVAILABLE,ASSIGNED,OFF_DUTY,INACTIVE]',
        ]);
        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        try {
            $updated = $drivers->updateDriverData($id, $this->request->getPost(), $existing);
            ActivityLogModel::record(
                'UPDATE_DRIVER',
                'drivers',
                $id,
                ['status' => $existing['status'], 'driver_type' => $existing['driver_type'] ?? 'PERMANENT'],
                ['status' => $updated['status'], 'driver_type' => $updated['driver_type']]
            );

            return redirect()->to(base_url('master/drivers'))->with('success', t('master.msg_driver_updated', [$updated['full_name']]));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function customers()
    {
        return view('master/customers', $this->viewData([
            'title'     => t('master.customers_title'),
            'customers' => model(CustomerModel::class)->listRecentActive(),
        ]));
    }

    public function storeCustomer()
    {
        $error = $this->firstValidationError([
            'name'            => 'required|max_length[100]',
            'phone'           => 'required|max_length[20]',
            'email'           => 'permit_empty|valid_email|max_length[100]',
            'identity_number' => 'required|max_length[30]',
            'address'         => 'permit_empty|max_length[500]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $created = model(CustomerModel::class)->registerCustomer($this->request->getPost());
        ActivityLogModel::record('CREATE_CUSTOMER', 'customers', $created['id'], null, ['customer_code' => $created['customer_code']]);

        $redirectTo = trim((string) $this->request->getPost('redirect_to'));
        if ($redirectTo === 'sales/orders/create') {
            return redirect()->to(base_url('sales/orders/create'))
                ->with('success', t('master.msg_customer_added', [$created['customer_code']]));
        }

        return $this->redirectToReturnOr('master/customers/show/' . $created['id'])
            ->with('success', t('master.msg_customer_added', [$created['customer_code']]));
    }

    public function showCustomer(int $id)
    {
        $customer = model(CustomerModel::class)->find($id);
        if (! $customer) {
            return redirect()->to(base_url('master/customers'))->with('error', t('customers.err_not_found'));
        }

        $orders = db_connect()->table('rental_orders')
            ->select('id, order_number, start_datetime, end_datetime, total_amount, status')
            ->where('customer_id', $id)
            ->orderBy('start_datetime', 'DESC')
            ->limit(20)
            ->get()
            ->getResultArray();

        return view('master/customer_detail', $this->viewData([
            'title'    => (string) $customer['name'],
            'customer' => $customer,
            'orders'   => $orders,
            'hasPhoto' => (new IdentityPhotoStorage())->pathFor($customer['identity_photo_path'] ?? null) !== null,
            'maxMb'    => IdentityPhotoStorage::MAX_BYTES / 1024 / 1024,
        ]));
    }

    public function updateCustomer(int $id)
    {
        $error = $this->firstValidationError([
            'name'            => 'required|max_length[100]',
            'phone'           => 'required|max_length[20]',
            'email'           => 'permit_empty|valid_email|max_length[100]',
            'identity_number' => 'required|max_length[30]',
            'address'         => 'permit_empty|max_length[500]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        try {
            (new CustomerService())->update($id, [
                'name'            => (string) $this->request->getPost('name'),
                'phone'           => (string) $this->request->getPost('phone'),
                'email'           => (string) $this->request->getPost('email'),
                'identity_number' => (string) $this->request->getPost('identity_number'),
                'address'         => (string) $this->request->getPost('address'),
            ], $this->actorId());
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('master/customers/show/' . $id))->with('success', t('customers.msg_saved'));
    }

    public function uploadIdentityPhoto(int $id)
    {
        $maxKb = (int) (IdentityPhotoStorage::MAX_BYTES / 1024);
        $rules = [
            'identity_photo' => [
                'label' => t('fields.identity_photo'),
                'rules' => 'uploaded[identity_photo]|max_size[identity_photo,' . $maxKb . ']'
                    . '|ext_in[identity_photo,jpg,jpeg,png,webp]'
                    . '|mime_in[identity_photo,' . implode(',', IdentityPhotoStorage::ALLOWED_MIME) . ']',
            ],
        ];
        if (! $this->validate($rules)) {
            $errors = $this->validator->getErrors();
            return redirect()->back()->with('error', (string) reset($errors));
        }

        try {
            (new CustomerService())->replaceIdentityPhoto($id, $this->request->getFile('identity_photo'), $this->actorId());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('master/customers/show/' . $id))->with('success', t('customers.msg_photo_uploaded'));
    }

    public function verifyCustomer(int $id)
    {
        try {
            (new CustomerService())->verify($id, $this->actorId());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('master/customers/show/' . $id))->with('success', t('customers.msg_verified'));
    }

    /**
     * Stream the ID photo to signed-in staff only. Never cached, never sniffed as another type.
     */
    public function identityPhoto(int $id)
    {
        $customer = model(CustomerModel::class)->find($id);
        $path     = (new IdentityPhotoStorage())->pathFor($customer['identity_photo_path'] ?? null);
        if ($path === null) {
            return $this->response->setStatusCode(404);
        }

        return $this->response
            ->setHeader('Content-Type', 'image/jpeg')
            ->setHeader('Content-Disposition', 'inline; filename="identity-' . $id . '.jpg"')
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }

    public function vendors()
    {
        return view('master/vendors', $this->viewData([
            'title'   => t('master.vendors_title'),
            'vendors' => model(PartnerVendorModel::class)->listAllActive(),
        ]));
    }

    public function storeVendor()
    {
        $error = $this->firstValidationError([
            'vendor_name'         => 'required|max_length[100]',
            'contact_person'      => 'required|max_length[100]',
            'phone_number'        => 'required|max_length[20]',
            'bank_name'           => 'required|max_length[50]',
            'bank_account_number' => 'required|max_length[30]',
            'bank_account_name'   => 'required|max_length[100]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $created = model(PartnerVendorModel::class)->registerVendor($this->request->getPost());
        ActivityLogModel::record('CREATE_VENDOR', 'partner_vendors', $created['id'], null, ['vendor_code' => $created['vendor_code']]);

        return redirect()->to(base_url('master/vendors'))->with('success', t('master.msg_vendor_added', [$created['vendor_code']]));
    }
}
