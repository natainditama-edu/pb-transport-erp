<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAccountingTablesAndViews extends Migration
{
  public function up(): void
  {
    // 1. accounts (Chart of Accounts, Odoo account.account style)
    $this->forge->addField([
      'id'              => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
      'account_code'    => ['type' => 'VARCHAR', 'constraint' => 20],
      'account_name'    => ['type' => 'VARCHAR', 'constraint' => 120],
      'account_name_en' => ['type' => 'VARCHAR', 'constraint' => 120],
      'account_type'    => ['type' => 'ENUM', 'constraint' => ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE']],
      'normal_balance'  => ['type' => 'ENUM', 'constraint' => ['DEBIT', 'CREDIT'], 'default' => 'DEBIT'],
      'is_reconcilable' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
      'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
      'created_at'      => ['type' => 'DATETIME', 'null' => true],
      'updated_at'      => ['type' => 'DATETIME', 'null' => true],
    ]);

    $this->forge->addKey('id', true);
    $this->forge->addUniqueKey('account_code');
    $this->forge->addKey('account_type');
    $this->forge->createTable('accounts', true);

    // 2. accounting_journals (Odoo account.journal style)
    $this->forge->addField([
      'id'                 => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
      'journal_code'       => ['type' => 'VARCHAR', 'constraint' => 10],
      'journal_name'       => ['type' => 'VARCHAR', 'constraint' => 100],
      'journal_name_en'    => ['type' => 'VARCHAR', 'constraint' => 100],
      'journal_type'       => ['type' => 'ENUM', 'constraint' => ['SALE', 'PURCHASE', 'BANK', 'CASH', 'GENERAL']],
      'default_account_id' => ['type' => 'INTEGER', 'unsigned' => true, 'null' => true],
      'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
      'created_at'         => ['type' => 'DATETIME', 'null' => true],
      'updated_at'         => ['type' => 'DATETIME', 'null' => true],
    ]);

    $this->forge->addKey('id', true);
    $this->forge->addUniqueKey('journal_code');
    $this->forge->addForeignKey('default_account_id', 'accounts', 'id', 'CASCADE', 'SET NULL');
    $this->forge->createTable('accounting_journals', true);

    // 3. journal_entries (Odoo account.move style)
    $this->forge->addField([
      'id'                => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
      'entry_number'      => ['type' => 'VARCHAR', 'constraint' => 30],
      'journal_id'        => ['type' => 'INTEGER', 'unsigned' => true],
      'entry_date'        => ['type' => 'DATE'],
      'reference_type'    => ['type' => 'ENUM', 'constraint' => ['RENTAL_ORDER', 'RENTAL_ORDER_CANCELLATION', 'TRIP_DISPATCH', 'PARTNER_PO', 'INVOICE', 'PARTNER_PAYABLE', 'MAINTENANCE', 'MANUAL'], 'null' => true],
      'reference_id'      => ['type' => 'INTEGER', 'unsigned' => true, 'null' => true],
      'memo'              => ['type' => 'VARCHAR', 'constraint' => 255],
      'total_debit'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
      'total_credit'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
      'status'            => ['type' => 'ENUM', 'constraint' => ['POSTED'], 'default' => 'POSTED'],
      'posted_by_user_id' => ['type' => 'INTEGER', 'unsigned' => true, 'null' => true],
      'posted_at'         => ['type' => 'DATETIME', 'null' => true],
      'created_at'        => ['type' => 'DATETIME', 'null' => true],
      'updated_at'        => ['type' => 'DATETIME', 'null' => true],
    ]);

    $this->forge->addKey('id', true);
    $this->forge->addUniqueKey('entry_number');
    $this->forge->addKey(['reference_type', 'reference_id']);
    $this->forge->addKey('entry_date');
    $this->forge->addKey('status');
    $this->forge->addForeignKey('journal_id', 'accounting_journals', 'id', 'CASCADE', 'RESTRICT');
    $this->forge->addForeignKey('posted_by_user_id', 'users', 'id', 'CASCADE', 'SET NULL');
    $this->forge->createTable('journal_entries', true);

    // 4. journal_items (Odoo account.move.line style)
    $this->forge->addField([
      'id'               => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
      'journal_entry_id' => ['type' => 'INTEGER', 'unsigned' => true],
      'account_id'       => ['type' => 'INTEGER', 'unsigned' => true],
      'partner_label'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
      'line_description' => ['type' => 'VARCHAR', 'constraint' => 255],
      'debit'            => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
      'credit'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00],
      'created_at'       => ['type' => 'DATETIME', 'null' => true],
      'updated_at'       => ['type' => 'DATETIME', 'null' => true],
    ]);

    $this->forge->addKey('id', true);
    $this->forge->addKey('journal_entry_id');
    $this->forge->addKey('account_id');
    $this->forge->addForeignKey('journal_entry_id', 'journal_entries', 'id', 'CASCADE', 'CASCADE');
    $this->forge->addForeignKey('account_id', 'accounts', 'id', 'CASCADE', 'RESTRICT');
    $this->forge->createTable('journal_items', true);

    // 5. account_payments (Odoo account.payment style)
    $this->forge->addField([
      'id'                  => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
      'payment_number'      => ['type' => 'VARCHAR', 'constraint' => 30],
      'payment_type'        => ['type' => 'ENUM', 'constraint' => ['INBOUND', 'OUTBOUND']],
      'payment_method'      => ['type' => 'ENUM', 'constraint' => ['BANK_TRANSFER', 'CASH'], 'default' => 'BANK_TRANSFER'],
      'payment_date'        => ['type' => 'DATE'],
      'amount'              => ['type' => 'DECIMAL', 'constraint' => '14,2'],
      'reference_type'      => ['type' => 'ENUM', 'constraint' => ['RENTAL_ORDER_DEPOSIT', 'RENTAL_ORDER_REFUND', 'DISPATCH_CASH_ADVANCE', 'INVOICE', 'PARTNER_PAYABLE', 'MAINTENANCE']],
      'reference_id'        => ['type' => 'INTEGER', 'unsigned' => true],
      'partner_name'        => ['type' => 'VARCHAR', 'constraint' => 100],
      'payment_reference'   => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
      'journal_entry_id'    => ['type' => 'INTEGER', 'unsigned' => true, 'null' => true],
      'recorded_by_user_id' => ['type' => 'INTEGER', 'unsigned' => true],
      'notes'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
      'created_at'          => ['type' => 'DATETIME', 'null' => true],
      'updated_at'          => ['type' => 'DATETIME', 'null' => true],
    ]);

    $this->forge->addKey('id', true);
    $this->forge->addUniqueKey('payment_number');
    $this->forge->addKey(['reference_type', 'reference_id']);
    $this->forge->addKey('payment_date');
    $this->forge->addForeignKey('journal_entry_id', 'journal_entries', 'id', 'CASCADE', 'SET NULL');
    $this->forge->addForeignKey('recorded_by_user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
    $this->forge->createTable('account_payments', true);

    // Cross-DBMS SQL Views (SQLite3 & MySQL/MariaDB compatible)
    $this->db->query('DROP VIEW IF EXISTS v_fleet_realtime_status');
    $this->db->query(
      "CREATE VIEW v_fleet_realtime_status AS
        SELECT
            v.id AS vehicle_id,
            v.police_number,
            vc.category_name,
            v.brand,
            v.model,
            v.transmission,
            v.current_odometer,
            (v.current_odometer - v.last_service_km) AS km_since_last_service,
            (5000 - (v.current_odometer - v.last_service_km)) AS km_until_next_service,
            v.status AS operational_status
        FROM vehicles v
        JOIN vehicle_categories vc ON v.category_id = vc.id
        WHERE v.ownership_status = 'INTERNAL' AND v.deleted_at IS NULL"
    );

    $this->db->query('DROP VIEW IF EXISTS v_upcoming_maintenance_alert');
    $this->db->query(
      "CREATE VIEW v_upcoming_maintenance_alert AS
        SELECT
            v.id AS vehicle_id,
            v.police_number,
            vc.category_name,
            v.current_odometer,
            v.last_service_km,
            (v.current_odometer - v.last_service_km) AS km_accumulated,
            CASE
                WHEN (v.current_odometer - v.last_service_km) >= 5000 THEN 'OVERDUE_SERVICE'
                WHEN (v.current_odometer - v.last_service_km) >= 4500 THEN 'WARNING_SERVICE_DUE'
                ELSE 'NORMAL'
            END AS maintenance_urgency
        FROM vehicles v
        JOIN vehicle_categories vc ON v.category_id = vc.id
        WHERE (v.current_odometer - v.last_service_km) >= 4500
          AND v.ownership_status = 'INTERNAL'
          AND v.deleted_at IS NULL"
    );

    $this->db->query('DROP VIEW IF EXISTS v_partner_rental_profit_analysis');
    $this->db->query(
      "CREATE VIEW v_partner_rental_profit_analysis AS
        SELECT
            ro.order_number,
            pv.vendor_name,
            po.po_number,
            ro.total_amount AS customer_selling_price,
            po.total_cost AS partner_cost_payable,
            (ro.total_amount - po.total_cost) AS net_profit_pb_transport,
            pp.status AS partner_settlement_status
        FROM rental_orders ro
        JOIN partner_pos po ON po.rental_order_id = ro.id
        JOIN partner_vendors pv ON po.vendor_id = pv.id
        JOIN partner_payables pp ON pp.partner_po_id = po.id"
    );

    $this->db->query('DROP VIEW IF EXISTS v_trial_balance');
    $this->db->query(
      "CREATE VIEW v_trial_balance AS
        SELECT
            a.id AS account_id,
            a.account_code,
            a.account_name,
            a.account_name_en,
            a.account_type,
            a.normal_balance,
            COALESCE(SUM(CASE WHEN je.status = 'POSTED' THEN ji.debit ELSE 0 END), 0) AS total_debit,
            COALESCE(SUM(CASE WHEN je.status = 'POSTED' THEN ji.credit ELSE 0 END), 0) AS total_credit,
            CASE
                WHEN a.normal_balance = 'DEBIT'
                    THEN COALESCE(SUM(CASE WHEN je.status = 'POSTED' THEN ji.debit - ji.credit ELSE 0 END), 0)
                ELSE COALESCE(SUM(CASE WHEN je.status = 'POSTED' THEN ji.credit - ji.debit ELSE 0 END), 0)
            END AS ending_balance
        FROM accounts a
        LEFT JOIN journal_items ji ON ji.account_id = a.id
        LEFT JOIN journal_entries je ON je.id = ji.journal_entry_id
        WHERE a.is_active = 1
        GROUP BY a.id, a.account_code, a.account_name, a.account_name_en, a.account_type, a.normal_balance"
    );
  }

  public function down(): void
  {
    $this->db->query('DROP VIEW IF EXISTS v_trial_balance');
    $this->db->query('DROP VIEW IF EXISTS v_partner_rental_profit_analysis');
    $this->db->query('DROP VIEW IF EXISTS v_upcoming_maintenance_alert');
    $this->db->query('DROP VIEW IF EXISTS v_fleet_realtime_status');

    $this->forge->dropTable('account_payments', true);
    $this->forge->dropTable('journal_items', true);
    $this->forge->dropTable('journal_entries', true);
    $this->forge->dropTable('accounting_journals', true);
    $this->forge->dropTable('accounts', true);
  }
}
