<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMasterTables extends Migration
{
    public function up(): void
    {
        // 1. roles: role_name is the stable code (e.g. FINANCE); is_system roles cannot be renamed or deleted.
        $this->forge->addField([
            'id'          => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'role_name'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255],
            'is_system'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('role_name');
        $this->forge->createTable('roles', true);

        // 1b. permissions: catalogue of permission codes checked by the app (e.g. sales.create).
        $this->forge->addField([
            'id'         => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 60],
            'module'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('permissions', true);

        // 1c. role_permissions: which permissions each role has (many-to-many).
        $this->forge->addField([
            'role_id'       => ['type' => 'INTEGER', 'unsigned' => true],
            'permission_id' => ['type' => 'INTEGER', 'unsigned' => true],
        ]);
        $this->forge->addKey(['role_id', 'permission_id'], true);
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('permission_id', 'permissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('role_permissions', true);

        // 2. users
        $this->forge->addField([
            'id'            => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'role_id'       => ['type' => 'INTEGER', 'unsigned' => true],
            'username'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'full_name'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'phone_number'  => ['type' => 'VARCHAR', 'constraint' => 20],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('username');
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('users', true);

        // 3. customers
        $this->forge->addField([
            'id'                  => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'customer_code'       => ['type' => 'VARCHAR', 'constraint' => 20],
            'name'                => ['type' => 'VARCHAR', 'constraint' => 100],
            'phone'               => ['type' => 'VARCHAR', 'constraint' => 20],
            'email'               => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'identity_number'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'identity_photo_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'address'             => ['type' => 'TEXT', 'null' => true],
            'is_verified'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('customer_code');
        $this->forge->addKey('phone');
        $this->forge->addKey('identity_number');
        $this->forge->createTable('customers', true);

        // 4. vehicle_categories
        $this->forge->addField([
            'id'               => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'category_name'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'seat_capacity'    => ['type' => 'SMALLINT', 'unsigned' => true],
            'base_hourly_rate' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('category_name');
        $this->forge->createTable('vehicle_categories', true);

        // 5. vehicles
        $this->forge->addField([
            'id'                  => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'category_id'         => ['type' => 'INTEGER', 'unsigned' => true],
            'police_number'       => ['type' => 'VARCHAR', 'constraint' => 15],
            'brand'               => ['type' => 'VARCHAR', 'constraint' => 50],
            'model'               => ['type' => 'VARCHAR', 'constraint' => 50],
            'year'                => ['type' => 'SMALLINT', 'unsigned' => true],
            'transmission'        => ['type' => 'ENUM', 'constraint' => ['MANUAL', 'AUTOMATIC'], 'default' => 'MANUAL'],
            'fuel_type'           => ['type' => 'ENUM', 'constraint' => ['GASOLINE', 'DIESEL'], 'default' => 'GASOLINE'],
            'ownership_status'    => ['type' => 'ENUM', 'constraint' => ['INTERNAL', 'PARTNER'], 'default' => 'INTERNAL'],
            'current_odometer'    => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'last_service_km'     => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'service_interval_km' => ['type' => 'INT', 'unsigned' => true, 'default' => 5000],
            'status'              => ['type' => 'ENUM', 'constraint' => ['AVAILABLE', 'RESERVED', 'IN_TRIP', 'MAINTENANCE'], 'default' => 'AVAILABLE'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('police_number');
        $this->forge->addKey('status');
        $this->forge->addKey('ownership_status');
        $this->forge->addForeignKey('category_id', 'vehicle_categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('vehicles', true);

        // 6. drivers (supports PERMANENT and FREELANCE, plus INACTIVE status for former drivers)
        $this->forge->addField([
            'id'           => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'driver_code'  => ['type' => 'VARCHAR', 'constraint' => 20],
            'driver_type'  => ['type' => 'ENUM', 'constraint' => ['PERMANENT', 'FREELANCE'], 'default' => 'PERMANENT'],
            'full_name'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'phone_number' => ['type' => 'VARCHAR', 'constraint' => 20],
            'sim_number'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'status'       => ['type' => 'ENUM', 'constraint' => ['AVAILABLE', 'ASSIGNED', 'OFF_DUTY', 'INACTIVE'], 'default' => 'AVAILABLE'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('driver_code');
        $this->forge->addKey('driver_type');
        $this->forge->addKey('status');
        $this->forge->createTable('drivers', true);

        // 7. partner_vendors
        $this->forge->addField([
            'id'                  => ['type' => 'INTEGER', 'unsigned' => true, 'auto_increment' => true],
            'vendor_code'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'vendor_name'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'contact_person'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'phone_number'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'bank_name'           => ['type' => 'VARCHAR', 'constraint' => 50],
            'bank_account_number' => ['type' => 'VARCHAR', 'constraint' => 30],
            'bank_account_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('vendor_code');
        $this->forge->createTable('partner_vendors', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('partner_vendors', true);
        $this->forge->dropTable('drivers', true);
        $this->forge->dropTable('vehicles', true);
        $this->forge->dropTable('vehicle_categories', true);
        $this->forge->dropTable('customers', true);
        $this->forge->dropTable('users', true);
        $this->forge->dropTable('role_permissions', true);
        $this->forge->dropTable('permissions', true);
        $this->forge->dropTable('roles', true);
    }
}
