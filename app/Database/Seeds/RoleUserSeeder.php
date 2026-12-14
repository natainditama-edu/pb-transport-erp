<?php

namespace App\Database\Seeds;

use App\Libraries\Rbac;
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
        'is_system'   => 1,
        'created_at'  => $now,
        'updated_at'  => $now,
      ],
      [
        'id'          => 2,
        'role_name'   => 'OPERATIONAL_MANAGER',
        'description' => 'Manajer operasional sewa, persetujuan PO rekanan B2B, dan penjadwalan armada',
        'is_system'   => 1,
        'created_at'  => $now,
        'updated_at'  => $now,
      ],
      [
        'id'          => 3,
        'role_name'   => 'SALES_ADMIN',
        'description' => 'Admin pemesanan loket dan reservasi kontrak sewa pelanggan',
        'is_system'   => 1,
        'created_at'  => $now,
        'updated_at'  => $now,
      ],
      [
        'id'          => 4,
        'role_name'   => 'FLEET_OFFICER',
        'description' => 'Petugas garasi Sanur, SPK jalan, inspeksi bodi, BBM, odometer, dan servis 5.000 KM',
        'is_system'   => 1,
        'created_at'  => $now,
        'updated_at'  => $now,
      ],
      [
        'id'          => 5,
        'role_name'   => 'FINANCE',
        'description' => 'Kasir dan akuntansi keuangan, validasi DP 50%, faktur, jurnal buku besar, dan pelunasan mitra',
        'is_system'   => 1,
        'created_at'  => $now,
        'updated_at'  => $now,
      ],
    ]);

    // Permission catalogue comes from Rbac::PERMISSIONS so code and database never drift.
    $permissionRows = [];
    foreach (Rbac::PERMISSIONS as $module => $codes) {
      foreach ($codes as $code) {
        $permissionRows[] = ['code' => $code, 'module' => $module, 'created_at' => $now, 'updated_at' => $now];
      }
    }
    $this->db->table('permissions')->insertBatch($permissionRows);

    $permissionIds = array_column($this->db->table('permissions')->select('id, code')->get()->getResultArray(), 'id', 'code');
    $roleIds       = array_column($this->db->table('roles')->select('id, role_name')->get()->getResultArray(), 'id', 'role_name');

    $grantRows = [];
    foreach (Rbac::DEFAULT_GRANTS as $roleName => $codes) {
      foreach ($codes as $code) {
        $grantRows[] = ['role_id' => (int) $roleIds[$roleName], 'permission_id' => (int) $permissionIds[$code]];
      }
    }
    $this->db->table('role_permissions')->insertBatch($grantRows);

    $this->db->table('users')->insertBatch([
      [
        'id'            => 1,
        'role_id'       => 1,
        'username'      => 'owner_putu',
        'password_hash' => $passwordHash,
        'full_name'     => 'I Putu Sudarsana',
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
        'full_name'     => 'I Made Bagus Dwi',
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
        'full_name'     => 'Ni Kadek Sintya',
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
        'full_name'     => 'I Nyoman Suweta',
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
        'full_name'     => 'Ni Ketut Ratna',
        'phone_number'  => '081238000005',
        'is_active'     => 1,
        'created_at'    => $now,
        'updated_at'    => $now,
      ],
      [
        'id'            => 6,
        'role_id'       => 3,
        'username'      => 'sales_wayan',
        'password_hash' => $passwordHash,
        'full_name'     => 'I Wayan Gede Artha',
        'phone_number'  => '081238000006',
        'is_active'     => 0,
        'created_at'    => $now,
        'updated_at'    => $now,
      ],
    ]);
  }
}
