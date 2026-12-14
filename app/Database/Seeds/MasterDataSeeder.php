<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('vehicle_categories')->insertBatch([
            ['id' => 1, 'category_name' => 'Avanza/Xenia',   'seat_capacity' => 7,  'base_hourly_rate' => 35000.00, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'category_name' => 'Innova Reborn',  'seat_capacity' => 7,  'base_hourly_rate' => 55000.00, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'category_name' => 'HiAce Commuter', 'seat_capacity' => 15, 'base_hourly_rate' => 95000.00, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('vehicles')->insertBatch([
            ['id' => 1,  'category_id' => 1, 'police_number' => 'DK 1101 PB', 'brand' => 'Toyota',   'model' => 'All New Avanza 1.3 MT',         'year' => 2021, 'transmission' => 'MANUAL',    'fuel_type' => 'GASOLINE', 'ownership_status' => 'INTERNAL', 'current_odometer' => 42150, 'last_service_km' => 40000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2,  'category_id' => 1, 'police_number' => 'DK 1102 PB', 'brand' => 'Toyota',   'model' => 'All New Avanza 1.3 MT',         'year' => 2022, 'transmission' => 'MANUAL',    'fuel_type' => 'GASOLINE', 'ownership_status' => 'INTERNAL', 'current_odometer' => 31200, 'last_service_km' => 30000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3,  'category_id' => 1, 'police_number' => 'DK 1103 PB', 'brand' => 'Toyota',   'model' => 'All New Avanza 1.5 AT',         'year' => 2023, 'transmission' => 'AUTOMATIC', 'fuel_type' => 'GASOLINE', 'ownership_status' => 'INTERNAL', 'current_odometer' => 18400, 'last_service_km' => 15000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4,  'category_id' => 1, 'police_number' => 'DK 1104 PB', 'brand' => 'Daihatsu', 'model' => 'Great New Xenia 1.3 MT',        'year' => 2021, 'transmission' => 'MANUAL',    'fuel_type' => 'GASOLINE', 'ownership_status' => 'INTERNAL', 'current_odometer' => 46800, 'last_service_km' => 45000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5,  'category_id' => 1, 'police_number' => 'DK 1105 PB', 'brand' => 'Daihatsu', 'model' => 'All New Xenia 1.5 AT',          'year' => 2022, 'transmission' => 'AUTOMATIC', 'fuel_type' => 'GASOLINE', 'ownership_status' => 'INTERNAL', 'current_odometer' => 27600, 'last_service_km' => 25000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6,  'category_id' => 2, 'police_number' => 'DK 1201 PB', 'brand' => 'Toyota',   'model' => 'Innova Reborn 2.4 G MT',        'year' => 2020, 'transmission' => 'MANUAL',    'fuel_type' => 'DIESEL', 'ownership_status' => 'INTERNAL', 'current_odometer' => 64750, 'last_service_km' => 60000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7,  'category_id' => 2, 'police_number' => 'DK 1202 PB', 'brand' => 'Toyota',   'model' => 'Innova Reborn 2.4 G AT',        'year' => 2021, 'transmission' => 'AUTOMATIC', 'fuel_type' => 'DIESEL', 'ownership_status' => 'INTERNAL', 'current_odometer' => 53900, 'last_service_km' => 50000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE',   'created_at' => $now, 'updated_at' => $now],
            ['id' => 8,  'category_id' => 2, 'police_number' => 'DK 1203 PB', 'brand' => 'Toyota',   'model' => 'Innova Reborn 2.4 Venturer AT', 'year' => 2022, 'transmission' => 'AUTOMATIC', 'fuel_type' => 'DIESEL', 'ownership_status' => 'INTERNAL', 'current_odometer' => 38200, 'last_service_km' => 35000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 9,  'category_id' => 2, 'police_number' => 'DK 1204 PB', 'brand' => 'Toyota',   'model' => 'Innova Reborn 2.4 G AT',        'year' => 2023, 'transmission' => 'AUTOMATIC', 'fuel_type' => 'DIESEL', 'ownership_status' => 'INTERNAL', 'current_odometer' => 21100, 'last_service_km' => 20000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 10, 'category_id' => 3, 'police_number' => 'DK 1301 PB', 'brand' => 'Toyota',   'model' => 'HiAce Commuter 2.5 MT',         'year' => 2019, 'transmission' => 'MANUAL',    'fuel_type' => 'DIESEL', 'ownership_status' => 'INTERNAL', 'current_odometer' => 88400, 'last_service_km' => 85000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 11, 'category_id' => 3, 'police_number' => 'DK 1302 PB', 'brand' => 'Toyota',   'model' => 'HiAce Commuter 2.5 MT',         'year' => 2021, 'transmission' => 'MANUAL',    'fuel_type' => 'DIESEL', 'ownership_status' => 'INTERNAL', 'current_odometer' => 54200, 'last_service_km' => 50000, 'service_interval_km' => 5000, 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('drivers')->insertBatch([
            ['id' => 1, 'driver_code' => 'DRV-001', 'driver_type' => 'PERMANENT', 'full_name' => 'I Wayan Sudira',   'phone_number' => '081339100001', 'sim_number' => 'SIM-A-51710123001',  'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'driver_code' => 'DRV-002', 'driver_type' => 'PERMANENT', 'full_name' => 'I Made Kariasa',   'phone_number' => '081339100002', 'sim_number' => 'SIM-A-51710123002',  'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'driver_code' => 'DRV-003', 'driver_type' => 'PERMANENT', 'full_name' => 'I Nyoman Sukadana','phone_number' => '081339100003', 'sim_number' => 'SIM-A-51710123003',  'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'driver_code' => 'DRV-004', 'driver_type' => 'PERMANENT', 'full_name' => 'I Ketut Mudita',   'phone_number' => '081339100004', 'sim_number' => 'SIM-A-51710123004',  'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'driver_code' => 'DRV-005', 'driver_type' => 'PERMANENT', 'full_name' => 'I Putu Arimbawa',  'phone_number' => '081339100005', 'sim_number' => 'SIM-B1-51710123005', 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'driver_code' => 'DRV-006', 'driver_type' => 'FREELANCE', 'full_name' => 'I Gede Suartana',  'phone_number' => '081339100006', 'sim_number' => 'SIM-B1-51710123006', 'status' => 'AVAILABLE', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'driver_code' => 'DRV-007', 'driver_type' => 'FREELANCE', 'full_name' => 'I Wayan Arnawa',   'phone_number' => '081339100007', 'sim_number' => 'SIM-A-51710123007',  'status' => 'OFF_DUTY',  'created_at' => $now, 'updated_at' => $now],
            ['id' => 8, 'driver_code' => 'DRV-008', 'driver_type' => 'FREELANCE', 'full_name' => 'I Komang Wirawan', 'phone_number' => '081339100008', 'sim_number' => 'SIM-A-51710123008',  'status' => 'INACTIVE',  'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('partner_vendors')->insertBatch([
            ['id' => 1, 'vendor_code' => 'VND-001', 'vendor_name' => 'Bali Tirta Rentcar Denpasar',   'contact_person' => 'Pak Wayan Tirta', 'phone_number' => '081239887766', 'bank_name' => 'Bank BCA',      'bank_account_number' => '0402889101',   'bank_account_name' => 'Wayan Tirta Yasa', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'vendor_code' => 'VND-002', 'vendor_name' => 'Dewata Mandiri Transport Sanur','contact_person' => 'Pak Gede Oka',    'phone_number' => '081239554433', 'bank_name' => 'Bank BPD Bali', 'bank_account_number' => '010022334455', 'bank_account_name' => 'Gede Oka Pratama', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('customers')->insertBatch([
            ['id' => 1, 'customer_code' => 'CUST-0001', 'name' => 'Bambang Prasetyo',    'phone' => '081802345678', 'email' => 'bambang.prasetyo@gmail.com', 'identity_number' => '3578011205850002', 'identity_photo_path' => null, 'address' => 'Jl. Darmo Permai No. 45, Surabaya',          'is_verified' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'customer_code' => 'CUST-0002', 'name' => 'Ayu Wulandari',       'phone' => '081237789012', 'email' => 'ayu.wulandari@yahoo.co.id',  'identity_number' => '3174055408910003', 'identity_photo_path' => null, 'address' => 'Jl. Danau Tamblingan No. 24, Sanur, Denpasar','is_verified' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'customer_code' => 'CUST-0003', 'name' => 'PT Nusantara Wisata', 'phone' => '081138904455', 'email' => 'ops@nusantarawisata.co.id',  'identity_number' => '5171042209880001', 'identity_photo_path' => null, 'address' => 'Jl. Bypass Ngurah Rai No. 88, Sanur, Bali',   'is_verified' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'customer_code' => 'CUST-0004', 'name' => 'Made Wiratama',       'phone' => '081999112233', 'email' => null,                          'identity_number' => '5103051507900004', 'identity_photo_path' => null, 'address' => 'Jl. Raya Kuta No. 12, Badung, Bali',           'is_verified' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
