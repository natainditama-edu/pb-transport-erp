<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFinanceAndAuditTables extends Migration
{
  public function up(): void
  {
    // 1. invoices
    $this->forge->addField([
      'id'              => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
      'invoice_number'  => ['type' => 'VARCHAR', 'constraint' => 30],
      'rental_order_id' => ['type' => 'INTEGER', 'unsigned' => true],
      'customer_id'     => ['type' => 'INTEGER', 'unsigned' => true],
      'invoice_date'    => ['type' => 'DATE'],
      'due_date'        => ['type' => 'DATE'],
      'subtotal'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
      'discount'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
      'tax'             => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
      'grand_total'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
      'paid_amount'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
      'balance_due'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
      'status'          => ['type' => 'ENUM', 'constraint' => ['DRAFT', 'POSTED', 'PAID'], 'default' => 'DRAFT'],
      'created_at'      => ['type' => 'DATETIME', 'null' => true],
      'updated_at'      => ['type' => 'DATETIME', 'null' => true],
    ]);

    $this->forge->addKey('id', true);
    $this->forge->addUniqueKey('invoice_number');
    $this->forge->addKey('customer_id');
    $this->forge->addKey('status');
    $this->forge->addForeignKey('rental_order_id', 'rental_orders', 'id', 'CASCADE', 'RESTRICT');
    $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'RESTRICT');
    $this->forge->createTable('invoices', true);

    // 2. invoice_items
    $this->forge->addField([
      'id'               => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
      'invoice_id'       => ['type' => 'INTEGER', 'unsigned' => true],
      'item_description' => ['type' => 'VARCHAR', 'constraint' => 255],
      'qty'              => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 1],
      'unit_price'       => ['type' => 'DECIMAL', 'constraint' => '12,2'],
      'subtotal'         => ['type' => 'DECIMAL', 'constraint' => '12,2'],
      'created_at'       => ['type' => 'DATETIME', 'null' => true],
      'updated_at'       => ['type' => 'DATETIME', 'null' => true],
    ]);

    $this->forge->addKey('id', true);
    $this->forge->addForeignKey('invoice_id', 'invoices', 'id', 'CASCADE', 'CASCADE');
    $this->forge->createTable('invoice_items', true);

    // 3. account_receivables
    $this->forge->addField([
      'id'                => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
      'invoice_id'        => ['type' => 'INTEGER', 'unsigned' => true],
      'customer_id'       => ['type' => 'INTEGER', 'unsigned' => true],
      'total_receivable'  => ['type' => 'DECIMAL', 'constraint' => '12,2'],
      'amount_paid'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
      'remaining_balance' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
      'status'            => ['type' => 'ENUM', 'constraint' => ['UNPAID', 'PARTIALLY_PAID', 'PAID'], 'default' => 'UNPAID'],
      'last_payment_date' => ['type' => 'DATE', 'null' => true],
      'created_at'        => ['type' => 'DATETIME', 'null' => true],
      'updated_at'        => ['type' => 'DATETIME', 'null' => true],
    ]);

    $this->forge->addKey('id', true);
    $this->forge->addUniqueKey('invoice_id');
    $this->forge->addKey('status');
    $this->forge->addForeignKey('invoice_id', 'invoices', 'id', 'CASCADE', 'RESTRICT');
    $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'RESTRICT');
    $this->forge->createTable('account_receivables', true);

    // 4. partner_payables
    $this->forge->addField([
      'id'                => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
      'partner_po_id'     => ['type' => 'INTEGER', 'unsigned' => true],
      'vendor_id'         => ['type' => 'INTEGER', 'unsigned' => true],
      'amount_payable'    => ['type' => 'DECIMAL', 'constraint' => '12,2'],
      'amount_paid'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
      'balance_due'       => ['type' => 'DECIMAL', 'constraint' => '12,2'],
      'payment_proof_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
      'status'            => ['type' => 'ENUM', 'constraint' => ['UNPAID', 'PAID'], 'default' => 'UNPAID'],
      'settlement_date'   => ['type' => 'DATE', 'null' => true],
      'created_at'        => ['type' => 'DATETIME', 'null' => true],
      'updated_at'        => ['type' => 'DATETIME', 'null' => true],
    ]);

    $this->forge->addKey('id', true);
    $this->forge->addUniqueKey('partner_po_id');
    $this->forge->addKey('status');
    $this->forge->addForeignKey('partner_po_id', 'partner_pos', 'id', 'CASCADE', 'RESTRICT');
    $this->forge->addForeignKey('vendor_id', 'partner_vendors', 'id', 'CASCADE', 'RESTRICT');
    $this->forge->createTable('partner_payables', true);

    // 5. activity_logs
    $this->forge->addField([
      'id'          => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
      'user_id'     => ['type' => 'INTEGER', 'unsigned' => true, 'null' => true],
      'action'      => ['type' => 'VARCHAR', 'constraint' => 50],
      'entity_name' => ['type' => 'VARCHAR', 'constraint' => 50],
      'entity_id'   => ['type' => 'INTEGER', 'unsigned' => true],
      'old_values'  => ['type' => 'TEXT', 'null' => true],
      'new_values'  => ['type' => 'TEXT', 'null' => true],
      'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45],
      'user_agent'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
      'created_at'  => ['type' => 'DATETIME', 'null' => true],
    ]);

    $this->forge->addKey('id', true);
    $this->forge->addKey(['entity_name', 'entity_id']);
    $this->forge->addKey('user_id');
    $this->forge->addKey('created_at');
    $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL');
    $this->forge->createTable('activity_logs', true);
  }

  public function down(): void
  {
    $this->forge->dropTable('activity_logs', true);
    $this->forge->dropTable('partner_payables', true);
    $this->forge->dropTable('account_receivables', true);
    $this->forge->dropTable('invoice_items', true);
    $this->forge->dropTable('invoices', true);
  }
}
