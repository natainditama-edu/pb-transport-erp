<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOperationalTables extends Migration
{
    public function up(): void
    {
        // 1. rental_orders (hourly duration + cancellation metadata)
        $this->forge->addField([
            'id'             => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'order_number'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'customer_id'    => ['type' => 'INTEGER', 'unsigned' => true],
            'user_id'        => ['type' => 'INTEGER', 'unsigned' => true],
            'order_date'     => ['type' => 'DATE'],
            'service_type'   => ['type' => 'ENUM', 'constraint' => ['WITH_DRIVER', 'SELF_DRIVE']],
            'start_datetime' => ['type' => 'DATETIME'],
            'end_datetime'   => ['type' => 'DATETIME'],
            'duration_hours' => ['type' => 'INT', 'unsigned' => true],
            'total_amount'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'dp_amount'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'balance_due'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'status'         => ['type' => 'ENUM', 'constraint' => ['DRAFT', 'AWAITING_DP', 'CONFIRMED', 'IN_TRIP', 'RETURNED', 'CLOSED', 'CANCELLED'], 'default' => 'DRAFT'],
            'cancel_reason'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'cancelled_at'   => ['type' => 'DATETIME', 'null' => true],
            'notes'          => ['type' => 'TEXT', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_number');
        $this->forge->addKey(['start_datetime', 'end_datetime', 'status']);
        $this->forge->addKey('customer_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('rental_orders', true);

        // 2. rental_order_items (hourly_rate)
        $this->forge->addField([
            'id'               => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'rental_order_id'  => ['type' => 'INTEGER', 'unsigned' => true],
            'vehicle_id'       => ['type' => 'INTEGER', 'unsigned' => true, 'null' => true],
            'category_id'      => ['type' => 'INTEGER', 'unsigned' => true],
            'is_partner_fleet' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'hourly_rate'      => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'subtotal'         => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'notes'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['vehicle_id', 'rental_order_id']);
        $this->forge->addForeignKey('rental_order_id', 'rental_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('vehicle_id', 'vehicles', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('category_id', 'vehicle_categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('rental_order_items', true);

        // 3. partner_pos
        $this->forge->addField([
            'id'              => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'po_number'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'rental_order_id' => ['type' => 'INTEGER', 'unsigned' => true],
            'vendor_id'       => ['type' => 'INTEGER', 'unsigned' => true],
            'po_date'         => ['type' => 'DATE'],
            'start_datetime'  => ['type' => 'DATETIME'],
            'end_datetime'    => ['type' => 'DATETIME'],
            'total_cost'      => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'status'          => ['type' => 'ENUM', 'constraint' => ['DRAFT', 'APPROVED', 'UNIT_RECEIVED', 'CLOSED', 'CANCELLED'], 'default' => 'DRAFT'],
            'notes'           => ['type' => 'TEXT', 'null' => true],
            'cancel_reason'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'cancelled_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('po_number');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('rental_order_id', 'rental_orders', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('vendor_id', 'partner_vendors', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('partner_pos', true);

        // 4. partner_po_items
        $this->forge->addField([
            'id'                     => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'partner_po_id'          => ['type' => 'INTEGER', 'unsigned' => true],
            'category_id'            => ['type' => 'INTEGER', 'unsigned' => true],
            'requested_qty'          => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 1],
            'cost_rate'              => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'subtotal'               => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'received_police_number' => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('partner_po_id', 'partner_pos', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('category_id', 'vehicle_categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('partner_po_items', true);

        // 5. trip_dispatches (single unified operational_allowance)
        $this->forge->addField([
            'id'                    => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'dispatch_number'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'rental_order_id'       => ['type' => 'INTEGER', 'unsigned' => true],
            'vehicle_id'            => ['type' => 'INTEGER', 'unsigned' => true],
            'driver_id'             => ['type' => 'INTEGER', 'unsigned' => true, 'null' => true],
            'departure_datetime'    => ['type' => 'DATETIME'],
            'return_datetime'       => ['type' => 'DATETIME', 'null' => true],
            'operational_allowance' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'status'                => ['type' => 'ENUM', 'constraint' => ['ISSUED', 'COMPLETED'], 'default' => 'ISSUED'],
            'notes'                 => ['type' => 'TEXT', 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('dispatch_number');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('rental_order_id', 'rental_orders', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('vehicle_id', 'vehicles', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('driver_id', 'drivers', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('trip_dispatches', true);

        // 6. vehicle_checklists
        $this->forge->addField([
            'id'                   => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'trip_dispatch_id'     => ['type' => 'INTEGER', 'unsigned' => true],
            'checklist_type'       => ['type' => 'ENUM', 'constraint' => ['DEPARTURE', 'RETURN']],
            'fuel_level'           => ['type' => 'ENUM', 'constraint' => ['FULL', 'THREE_QUARTERS', 'HALF', 'QUARTER', 'EMPTY']],
            'odometer_reading'     => ['type' => 'INT', 'unsigned' => true],
            'body_condition_notes' => ['type' => 'TEXT', 'null' => true],
            'inspector_user_id'    => ['type' => 'INTEGER', 'unsigned' => true],
            'inspected_at'         => ['type' => 'DATETIME'],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('checklist_type');
        $this->forge->addForeignKey('trip_dispatch_id', 'trip_dispatches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('inspector_user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('vehicle_checklists', true);

        // 7. odometer_logs
        $this->forge->addField([
            'id'                => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'vehicle_id'        => ['type' => 'INTEGER', 'unsigned' => true],
            'trip_dispatch_id'  => ['type' => 'INTEGER', 'unsigned' => true],
            'previous_km'       => ['type' => 'INT', 'unsigned' => true],
            'current_km'        => ['type' => 'INT', 'unsigned' => true],
            'trip_km'           => ['type' => 'INT', 'unsigned' => true],
            'logged_at'         => ['type' => 'DATETIME'],
            'logged_by_user_id' => ['type' => 'INTEGER', 'unsigned' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['vehicle_id', 'logged_at']);
        $this->forge->addForeignKey('vehicle_id', 'vehicles', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('trip_dispatch_id', 'trip_dispatches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('logged_by_user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('odometer_logs', true);

        // 8. maintenance_logs
        $this->forge->addField([
            'id'              => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'vehicle_id'      => ['type' => 'INTEGER', 'unsigned' => true],
            'odometer_log_id' => ['type' => 'INTEGER', 'unsigned' => true, 'null' => true],
            'service_date'    => ['type' => 'DATE'],
            'service_type'    => ['type' => 'ENUM', 'constraint' => ['ROUTINE_5000KM', 'REPAIR', 'TIRE_REPLACEMENT'], 'default' => 'ROUTINE_5000KM'],
            'km_at_service'   => ['type' => 'INT', 'unsigned' => true],
            'workshop_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'service_cost'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'description'     => ['type' => 'TEXT'],
            'status'          => ['type' => 'ENUM', 'constraint' => ['SCHEDULED', 'COMPLETED'], 'default' => 'SCHEDULED'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['vehicle_id', 'status']);
        $this->forge->addForeignKey('vehicle_id', 'vehicles', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('odometer_log_id', 'odometer_logs', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('maintenance_logs', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('maintenance_logs', true);
        $this->forge->dropTable('odometer_logs', true);
        $this->forge->dropTable('vehicle_checklists', true);
        $this->forge->dropTable('trip_dispatches', true);
        $this->forge->dropTable('partner_po_items', true);
        $this->forge->dropTable('partner_pos', true);
        $this->forge->dropTable('rental_order_items', true);
        $this->forge->dropTable('rental_orders', true);
    }
}
