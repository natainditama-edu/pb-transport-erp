<?php

namespace App\Database\Seeds;

use App\Libraries\IdentityPhotoStorage;
use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
  public function run(): void
  {
    $tables = [
      'activity_logs',
      'account_payments',
      'journal_items',
      'journal_entries',
      'accounting_journals',
      'accounts',
      'partner_payables',
      'account_receivables',
      'invoice_items',
      'invoices',
      'maintenance_logs',
      'odometer_logs',
      'vehicle_checklists',
      'trip_dispatches',
      'partner_po_items',
      'partner_pos',
      'rental_order_items',
      'rental_orders',
      'partner_vendors',
      'drivers',
      'vehicles',
      'vehicle_categories',
      'customers',
      'users',
      'role_permissions',
      'permissions',
      'roles',
    ];

    if ($this->db->DBDriver === 'SQLite3') {
      $this->db->simpleQuery('PRAGMA foreign_keys = OFF');
    } else {
      $this->db->simpleQuery('SET FOREIGN_KEY_CHECKS = 0');
    }

    foreach ($tables as $table) {
      if ($this->db->tableExists($table)) {
        $this->db->table($table)->emptyTable();
        if ($this->db->DBDriver === 'SQLite3') {
          $this->db->query("DELETE FROM sqlite_sequence WHERE name = ?", [$table]);
        }
      }
    }

    if ($this->db->DBDriver === 'SQLite3') {
      $this->db->simpleQuery('PRAGMA foreign_keys = ON');
    } else {
      $this->db->simpleQuery('SET FOREIGN_KEY_CHECKS = 1');
    }

    // Reseeding replaces every customer, so their stored ID photos are orphaned: remove them.
    (new IdentityPhotoStorage())->purgeAll();

    $this->call(RoleUserSeeder::class);
    $this->call(MasterDataSeeder::class);
    $this->call(AccountingSeeder::class);
    $this->call(SampleTransactionSeeder::class);
  }
}
