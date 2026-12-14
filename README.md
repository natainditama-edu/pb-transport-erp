# PB Transport ERP (Putra Bali Transport)

Sistem Enterprise Resource Planning berbasis CodeIgniter 4 untuk operasional penyewaan kendaraan, garasi Sanur, kemitraan B2B, dan akuntansi berpasangan (double-entry) **Putra Bali Transport**.

## Ringkasan Modul Utama

1. **Kontrak Sewa Terpadu (`/sales/orders`)**
   - Perhitungan tarif sewa berbasis **per jam** (`hourly_rate` x `duration_hours` x `qty`).
   - Seluruh tahapan siklus kontrak (`Menunggu DP` -> `Terkonfirmasi` -> `Sedang Jalan` -> `Kembali` -> `Selesai` atau `Dibatalkan`) dijalankan langsung pada halaman **Detail Kontrak** (`/sales/orders/show/{id}`).
   - Mendukung verifikasi pembayaran awal **DP minimal 50%** maupun **Bayar Lunas 100%** (otomatis menerbitkan Faktur berstatus `Paid` tanpa sisa tagihan).
   - Pembatalan kontrak sebelum keberangkatan (`sales.cancel`) otomatis melepas armada, membatalkan draf PO mitra, dan merekonsiliasi jurnal pengembalian atau penghangusan DP.
   - Cetakan Surat Perjanjian Sewa tanpa kolom tanda tangan pelanggan, serta cetakan Faktur Tagihan lengkap dengan blok tanda tangan resmi Bagian Keuangan PB Transport.
2. **Garasi, SPK Jalan & Servis 5.000 KM (`/fleet/dispatches`, `/fleet/maintenance`)**
   - Satu input terpadu **Uang Jalan Operasional Supir (Rp)** (`operational_allowance`) yang otomatis tercatat ke Jurnal Kas Kecil Garasi.
   - Evaluasi otomatis ambang servis berkala 5.000 KM saat pencatatan odometer kepulangan.
3. **Kemitraan Sub-Rental B2B (`/procurement/orders`)**
   - Pembuatan Draf PO Mitra otomatis saat permintaan melebihi ketersediaan 11 unit internal.
4. **Akuntansi Berpasangan Gaya Odoo (`/accounting/journals`, `/accounting/reports`)**
   - Entri jurnal berpasangan otomatis & manual, Bagan Akun & Neraca Saldo (`v_trial_balance`), Register Pembayaran, Laporan Laba Rugi, dan Neraca.
5. **Data Master (`/master/categories`, `/master/vehicles`, `/master/drivers`, `/master/customers`, `/master/vendors`)**
   - Pengelolaan **Kategori Armada** beserta tarif dasar per jam.
   - Pengelolaan **Data Supir** dengan kategori **Supir Resmi** (`PERMANENT`) dan **Supir Freelance** (`FREELANCE`), serta status **Tidak Aktif** (`INACTIVE`) bagi pengemudi yang sudah berhenti bekerja.
   - Lokalisasi penuh Bahasa Indonesia (`id`) dan Bahasa Inggris (`en`).

## Menjalankan Aplikasi Secara Lokal

```powershell
php spark migrate:refresh
php spark db:seed DatabaseSeeder
php spark serve --port 8080
```

Lihat [AKUN_SISTEM.md](AKUN_SISTEM.md) untuk daftar akun petugas dan matriks RBAC, serta [GLOSSARY.md](GLOSSARY.md) untuk kamus istilah domain.
