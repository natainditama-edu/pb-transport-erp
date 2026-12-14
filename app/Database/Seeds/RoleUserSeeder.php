<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RoleUserSeeder extends Seeder
{
  public function run(): void
  {
    $now = date('Y-m-d H:i:s');
    $passwordHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    $this->db->table('roles')->insertBatch([
      [
        'id'          => 1,
        'role_name'   => 'OWNER',
        'description' => 'Pemilik PB Transport, otorisasi keuangan, akuntansi, dan pengawasan armada',
        'created_at'  => $now,
        'updated_at'  => $now,
      ],
      [
        'id'          => 2,
        'role_name'   => 'OPERATIONAL_MANAGER',
        'description' => 'Manajer operasional sewa, persetujuan PO rekanan B2B, dan penjadwalan armada',
        'created_at'  => $now,
        'updated_at'  => $now,
      ],
      [
        'id'          => 3,
        'role_name'   => 'SALES_ADMIN',
        'description' => 'Admin pemesanan loket dan reservasi kontrak sewa pelanggan',
        'created_at'  => $now,
        'updated_at'  => $now,
      ],
      [
        'id'          => 4,
        'role_name'   => 'FLEET_OFFICER',
        'description' => 'Petugas garasi Sanur, SPK jalan, inspeksi bodi, BBM, odometer, dan servis 5.000 KM',
        'created_at'  => $now,
        'updated_at'  => $now,
      ],
      [
        'id'          => 5,
        'role_name'   => 'FINANCE',
        'description' => 'Kasir dan akuntansi keuangan, validasi DP 50%, faktur, jurnal buku besar, dan pelunasan mitra',
        'created_at'  => $now,
        'updated_at'  => $now,
      ],
    ]);

    $this->db->table('users')->insertBatch([
      [
        'id'            => 1,
        'role_id'       => 1,
        'username'      => 'owner_putu',
        'password_hash' => $passwordHash,
        'full_name'     => 'I Putu Sudarsana (Owner)',
        'phone_number'  => '081238000001',
        'is_active'     => 1,
        'created_at'    => $now,
        'updated_at'    => $now,
      ],
      [
        'id'            => 2,
        'role_id'       => 2,
        'username'      => 'manager_made',
        'password_hash' => $passwordHash,
        'full_name'     => 'I Made Bagus Dwi (Anak / Manager)',
        'phone_number'  => '081238000002',
        'is_active'     => 1,
        'created_at'    => $now,
        'updated_at'    => $now,
      ],
      [
        'id'            => 3,
        'role_id'       => 3,
        'username'      => 'sales_kadek',
        'password_hash' => $passwordHash,
        'full_name'     => 'Ni Kadek Sintya (Admin Sales)',
        'phone_number'  => '081238000003',
        'is_active'     => 1,
        'created_at'    => $now,
        'updated_at'    => $now,
      ],
      [
        'id'            => 4,
        'role_id'       => 4,
        'username'      => 'fleet_nyoman',
        'password_hash' => $passwordHash,
        'full_name'     => 'I Nyoman Suweta (Staf Garasi Sanur)',
        'phone_number'  => '081238000004',
        'is_active'     => 1,
        'created_at'    => $now,
        'updated_at'    => $now,
      ],
      [
        'id'            => 5,
        'role_id'       => 5,
        'username'      => 'finance_ketut',
        'password_hash' => $passwordHash,
        'full_name'     => 'Ni Ketut Ratna (Kasir Finance)',
        'phone_number'  => '081238000005',
        'is_active'     => 1,
        'created_at'    => $now,
        'updated_at'    => $now,
      ],
    ]);
  }
}
