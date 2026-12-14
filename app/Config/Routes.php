<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attemptLogin');

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes) {
    $routes->post('logout', 'Auth::logout');
    $routes->post('locale', 'Locale::switchLocale');
    $routes->get('/', 'Dashboard::index');
    $routes->get('dashboard', 'Dashboard::index');
    $routes->get('search', 'Search::index', ['filter' => 'auth:search.use']);

    $routes->get('calendar', 'Calendar::index', ['filter' => 'auth:calendar.view']);
    $routes->get('calendar/events', 'Calendar::events', ['filter' => 'auth:calendar.view']);

    $routes->get('sales/orders', 'Sales::orders', ['filter' => 'auth:sales.view']);
    $routes->get('sales/orders/create', 'Sales::createOrder', ['filter' => 'auth:sales.create']);
    $routes->post('sales/orders/store', 'Sales::storeOrder', ['filter' => 'auth:sales.create']);
    $routes->get('sales/orders/show/(:num)', 'Sales::showOrder/$1', ['filter' => 'auth:sales.view']);
    $routes->post('sales/orders/cancel/(:num)', 'Sales::cancelOrder/$1', ['filter' => 'auth:sales.cancel']);
    $routes->get('sales/orders/print/(:num)', 'Sales::printAgreement/$1', ['filter' => 'auth:sales.view']);
    $routes->get('sales/availability', 'Sales::availability', ['filter' => 'auth:availability.view']);

    $routes->get('procurement/orders', 'Procurement::orders', ['filter' => 'auth:procurement.view']);
    $routes->get('procurement/orders/show/(:num)', 'Procurement::show/$1', ['filter' => 'auth:procurement.view']);
    $routes->post('procurement/orders/approve/(:num)', 'Procurement::approve/$1', ['filter' => 'auth:procurement.approve']);
    $routes->post('procurement/orders/receive/(:num)', 'Procurement::receive/$1', ['filter' => 'auth:procurement.receive']);
    $routes->post('procurement/orders/cancel/(:num)', 'Procurement::cancel/$1', ['filter' => 'auth:procurement.cancel']);

    $routes->get('fleet/dispatches', 'Fleet::dispatches', ['filter' => 'auth:fleet.view']);
    $routes->get('fleet/dispatches/create/(:num)', 'Fleet::createDispatch/$1', ['filter' => 'auth:fleet.dispatch']);
    $routes->post('fleet/dispatches/store', 'Fleet::storeDispatch', ['filter' => 'auth:fleet.dispatch']);
    $routes->get('fleet/dispatches/show/(:num)', 'Fleet::showDispatch/$1', ['filter' => 'auth:fleet.view']);
    $routes->get('fleet/dispatches/print/(:num)', 'Fleet::printSpk/$1', ['filter' => 'auth:fleet.view']);
    $routes->get('fleet/checklists/create/(:num)', 'Fleet::createChecklist/$1', ['filter' => 'auth:fleet.return']);
    $routes->post('fleet/checklists/store', 'Fleet::storeChecklist', ['filter' => 'auth:fleet.return']);
    $routes->get('fleet/maintenance', 'Fleet::maintenance', ['filter' => 'auth:fleet.view']);
    $routes->post('fleet/maintenance/store', 'Fleet::storeMaintenance', ['filter' => 'auth:fleet.maintenance']);
    $routes->post('fleet/maintenance/complete/(:num)', 'Fleet::completeMaintenance/$1', ['filter' => 'auth:fleet.maintenance']);
    $routes->get('fleet/odometer', 'Fleet::odometer', ['filter' => 'auth:fleet.view']);

    $routes->get('finance/dp', 'Finance::dpVerification', ['filter' => 'auth:finance.verify_dp']);
    $routes->post('finance/dp/verify/(:num)', 'Finance::verifyDp/$1', ['filter' => 'auth:finance.verify_dp']);
    $routes->get('finance/invoices', 'Finance::invoices', ['filter' => 'auth:finance.view']);
    $routes->get('finance/invoices/create/(:num)', 'Finance::createInvoice/$1', ['filter' => 'auth:finance.invoice']);
    $routes->post('finance/invoices/store', 'Finance::storeInvoice', ['filter' => 'auth:finance.invoice']);
    $routes->get('finance/invoices/show/(:num)', 'Finance::showInvoice/$1', ['filter' => 'auth:finance.view']);
    $routes->post('finance/invoices/pay/(:num)', 'Finance::payInvoice/$1', ['filter' => 'auth:finance.pay_invoice']);
    $routes->get('finance/invoices/print/(:num)', 'Finance::printInvoice/$1', ['filter' => 'auth:finance.view']);
    $routes->get('finance/payables', 'Finance::payables', ['filter' => 'auth:finance.view']);
    $routes->post('finance/payables/settle/(:num)', 'Finance::settlePayable/$1', ['filter' => 'auth:finance.settle_payable']);
    $routes->get('finance/profit', 'Finance::profit', ['filter' => 'auth:finance.profit']);

    $routes->get('accounting/journals', 'Accounting::journals', ['filter' => 'auth:accounting.view']);
    $routes->get('accounting/journals/create', 'Accounting::createJournal', ['filter' => 'auth:accounting.manage']);
    $routes->post('accounting/journals/store', 'Accounting::storeJournal', ['filter' => 'auth:accounting.manage']);
    $routes->get('accounting/journals/show/(:num)', 'Accounting::showJournal/$1', ['filter' => 'auth:accounting.view']);
    $routes->get('accounting/coa', 'Accounting::coa', ['filter' => 'auth:accounting.view']);
    $routes->get('accounting/payments', 'Accounting::payments', ['filter' => 'auth:accounting.view']);
    $routes->get('accounting/reports', 'Accounting::reports', ['filter' => 'auth:accounting.view']);

    $routes->get('master/categories', 'Master::categories', ['filter' => 'auth:master.vehicles.view']);
    $routes->post('master/categories/store', 'Master::storeCategory', ['filter' => 'auth:master.vehicles.manage']);
    $routes->post('master/categories/update/(:num)', 'Master::updateCategory/$1', ['filter' => 'auth:master.vehicles.manage']);
    $routes->get('master/vehicles', 'Master::vehicles', ['filter' => 'auth:master.vehicles.view']);
    $routes->post('master/vehicles/store', 'Master::storeVehicle', ['filter' => 'auth:master.vehicles.manage']);
    $routes->post('master/vehicles/update/(:num)', 'Master::updateVehicle/$1', ['filter' => 'auth:master.vehicles.manage']);
    $routes->get('master/drivers', 'Master::drivers', ['filter' => 'auth:master.drivers.view']);
    $routes->post('master/drivers/store', 'Master::storeDriver', ['filter' => 'auth:master.drivers.manage']);
    $routes->post('master/drivers/update/(:num)', 'Master::updateDriver/$1', ['filter' => 'auth:master.drivers.manage']);
    $routes->get('master/customers', 'Master::customers', ['filter' => 'auth:master.customers.view']);
    $routes->post('master/customers/store', 'Master::storeCustomer', ['filter' => 'auth:master.customers.manage']);
    $routes->get('master/customers/show/(:num)', 'Master::showCustomer/$1', ['filter' => 'auth:master.customers.view']);
    $routes->post('master/customers/update/(:num)', 'Master::updateCustomer/$1', ['filter' => 'auth:master.customers.manage']);
    $routes->post('master/customers/verify/(:num)', 'Master::verifyCustomer/$1', ['filter' => 'auth:master.customers.manage']);
    $routes->post('master/customers/identity-photo/(:num)', 'Master::uploadIdentityPhoto/$1', ['filter' => 'auth:master.customers.manage']);
    $routes->get('master/customers/identity-photo/(:num)', 'Master::identityPhoto/$1', ['filter' => 'auth:master.customers.view']);
    $routes->get('master/vendors', 'Master::vendors', ['filter' => 'auth:master.vendors.view']);
    $routes->post('master/vendors/store', 'Master::storeVendor', ['filter' => 'auth:master.vendors.manage']);

    $routes->get('audit/logs', 'Audit::logs', ['filter' => 'auth:audit.view']);

    $routes->get('account', 'Account::index');
    $routes->post('account/profile', 'Account::updateProfile');
    $routes->post('account/password', 'Account::changePassword');

    $routes->get('settings/users', 'Users::index', ['filter' => 'auth:users.manage']);
    $routes->post('settings/users/store', 'Users::store', ['filter' => 'auth:users.manage']);
    $routes->get('settings/users/show/(:num)', 'Users::show/$1', ['filter' => 'auth:users.manage']);
    $routes->post('settings/users/access/(:num)', 'Users::updateAccess/$1', ['filter' => 'auth:users.manage']);
    $routes->post('settings/users/reset-password/(:num)', 'Users::resetPassword/$1', ['filter' => 'auth:users.manage']);

    $routes->get('settings/roles', 'Roles::index', ['filter' => 'auth:roles.manage']);
    $routes->post('settings/roles/store', 'Roles::store', ['filter' => 'auth:roles.manage']);
    $routes->get('settings/roles/show/(:num)', 'Roles::show/$1', ['filter' => 'auth:roles.manage']);
    $routes->post('settings/roles/update/(:num)', 'Roles::update/$1', ['filter' => 'auth:roles.manage']);
    $routes->post('settings/roles/delete/(:num)', 'Roles::delete/$1', ['filter' => 'auth:roles.manage']);
});
