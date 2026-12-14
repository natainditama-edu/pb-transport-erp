<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AccountingSeeder extends Seeder
{
  public function run(): void
  {
    $now = date('Y-m-d H:i:s');

    $this->db->table('accounts')->insertBatch([
      ['id' => 1,  'account_code' => '1101', 'account_name' => 'Kas Kecil Garasi Sanur',        'account_name_en' => 'Garage Petty Cash',             'account_type' => 'ASSET',     'normal_balance' => 'DEBIT',  'is_reconcilable' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 2,  'account_code' => '1102', 'account_name' => 'Bank BCA Operasional',          'account_name_en' => 'Operating Bank BCA',            'account_type' => 'ASSET',     'normal_balance' => 'DEBIT',  'is_reconcilable' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 3,  'account_code' => '1103', 'account_name' => 'Piutang Usaha Sewa',            'account_name_en' => 'Accounts Receivable',           'account_type' => 'ASSET',     'normal_balance' => 'DEBIT',  'is_reconcilable' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 4,  'account_code' => '1104', 'account_name' => 'Uang Muka Operasional Supir',   'account_name_en' => 'Driver Operational Advance',    'account_type' => 'ASSET',     'normal_balance' => 'DEBIT',  'is_reconcilable' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 5,  'account_code' => '2101', 'account_name' => 'Utang Titipan Sewa Mitra B2B',  'account_name_en' => 'Partner Sub-Rental Payable',    'account_type' => 'LIABILITY', 'normal_balance' => 'CREDIT', 'is_reconcilable' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 6,  'account_code' => '2102', 'account_name' => 'Uang Muka Pelanggan (DP Sewa)', 'account_name_en' => 'Unearned Customer Deposit',     'account_type' => 'LIABILITY', 'normal_balance' => 'CREDIT', 'is_reconcilable' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 7,  'account_code' => '3101', 'account_name' => 'Modal Pemilik PB Transport',    'account_name_en' => 'Owner Capital Equity',          'account_type' => 'EQUITY',    'normal_balance' => 'CREDIT', 'is_reconcilable' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 8,  'account_code' => '4101', 'account_name' => 'Pendapatan Sewa Armada',        'account_name_en' => 'Fleet Rental Revenue',          'account_type' => 'REVENUE',   'normal_balance' => 'CREDIT', 'is_reconcilable' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 9,  'account_code' => '4102', 'account_name' => 'Pendapatan Layanan Tambahan',   'account_name_en' => 'Extra Charges & Overtime',      'account_type' => 'REVENUE',   'normal_balance' => 'CREDIT', 'is_reconcilable' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 10, 'account_code' => '5101', 'account_name' => 'Beban Sub-Rental Mitra B2B',    'account_name_en' => 'Partner Sub-Rental Expense',    'account_type' => 'EXPENSE',   'normal_balance' => 'DEBIT',  'is_reconcilable' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 11, 'account_code' => '5102', 'account_name' => 'Beban BBM, Tol dan Parkir',     'account_name_en' => 'Fuel, Toll & Parking Expense',  'account_type' => 'EXPENSE',   'normal_balance' => 'DEBIT',  'is_reconcilable' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 12, 'account_code' => '5103', 'account_name' => 'Beban Servis dan Pemeliharaan', 'account_name_en' => 'Fleet Maintenance Expense',     'account_type' => 'EXPENSE',   'normal_balance' => 'DEBIT',  'is_reconcilable' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
    ]);

    $this->db->table('accounting_journals')->insertBatch([
      ['id' => 1, 'journal_code' => 'INV',  'journal_name' => 'Jurnal Faktur Sewa',         'journal_name_en' => 'Customer Invoices Journal',   'journal_type' => 'SALE',     'default_account_id' => 8,    'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 2, 'journal_code' => 'BILL', 'journal_name' => 'Jurnal Tagihan Mitra B2B',   'journal_name_en' => 'Partner Sub-Rental Journal',  'journal_type' => 'PURCHASE', 'default_account_id' => 10,   'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 3, 'journal_code' => 'BNK1', 'journal_name' => 'Jurnal Bank BCA',            'journal_name_en' => 'Bank BCA Journal',            'journal_type' => 'BANK',     'default_account_id' => 2,    'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 4, 'journal_code' => 'CSH1', 'journal_name' => 'Jurnal Kas Kecil Garasi',    'journal_name_en' => 'Garage Petty Cash Journal',   'journal_type' => 'CASH',     'default_account_id' => 1,    'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
      ['id' => 5, 'journal_code' => 'MISC', 'journal_name' => 'Jurnal Umum & Penyesuaian',  'journal_name_en' => 'Miscellaneous Journal',       'journal_type' => 'GENERAL',  'default_account_id' => null, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
    ]);
  }
}
