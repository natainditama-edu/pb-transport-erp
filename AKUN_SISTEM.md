# Akun Pengguna dan Hak Akses Sistem PB Transport

Dokumen ini memuat kredensial akun bawaan yang diisi oleh `RoleUserSeeder` beserta pembagian hak akses pada antarmuka, tampilan ringkasan (Dashboard), dan validasi rute di sisi server.

## Daftar Akun Sistem

Seluruh akun bawaan menggunakan kata sandi awal yang di-hash menggunakan `bcrypt`:

- **Kata sandi awal:** `password`

| Username        | Nama Lengkap                        | Telepon        | Kode Peran            | Label Peran             | Fokus Utama pada Dashboard                                                                                                                  |
| :-------------- | :---------------------------------- | :------------- | :-------------------- | :---------------------- | :------------------------------------------------------------------------------------------------------------------------------------------ |
| `owner_putu`    | I Putu Sudarsana                    | `081238000001` | `OWNER`               | Pemilik (Owner)         | Grafik kinerja keuangan & kesiapan 11 armada, saldo kas/bank, piutang, utang mitra, laba bersih buku besar, dan seluruh antrean operasional |
| `manager_made`  | I Made Bagus Dwi                    | `081238000002` | `OPERATIONAL_MANAGER` | Manajer Operasional     | Grafik keuangan & kesiapan armada, kalender jadwal, persetujuan PO rekanan B2B, peringatan servis 5.000 KM, dan laporan buku besar          |
| `sales_kadek`   | Ni Kadek Sintya                     | `081238000003` | `SALES_ADMIN`         | Admin Pemesanan (Sales) | Kontrak berstatus DRAFT/AWAITING_DP/CONFIRMED, pembuatan kontrak baru, kalender jadwal sewa, dan grafik kesiapan unit per kategori             |
| `fleet_nyoman`  | I Nyoman Suweta                     | `081238000004` | `FLEET_OFFICER`       | Petugas Garasi (Fleet)  | Kontrak berstatus CONFIRMED/IN_TRIP, penerbitan SPK Jalan, pencatatan kembali & odometer, kalender jadwal garasi, dan servis 5.000 KM        |
| `finance_ketut` | Ni Ketut Ratna                      | `081238000005` | `FINANCE`             | Kasir & Keuangan        | Validasi DP 50% atau Lunas 100%, penerbitan & pelunasan faktur, pelunasan utang mitra, entri jurnal umum, COA, dan laporan keuangan        |
| `sales_wayan`   | I Wayan Gede Artha                  | `081238000006` | `SALES_ADMIN`         | Admin Pemesanan (Sales) | Akun nonaktif (contoh mantan staf): tidak bisa masuk, sesi lama langsung berakhir                                                          |

## Matriks Hak Akses (UI dan Server)

Setiap rute dilindungi oleh `AuthFilter` (`auth:<izin>`) di sisi server dan elemen navigasi/aksi disesuaikan melalui helper `can('<izin>')` di antarmuka. `AuthFilter` membaca ulang akun dari database di setiap permintaan, jadi menonaktifkan akun atau mengganti perannya langsung berlaku tanpa menunggu pengguna keluar.

Izin disimpan di tabel `permissions` dan `role_permissions`. Matriks di bawah adalah **izin awal** dari seeder (`Rbac::DEFAULT_GRANTS`); Pemilik bisa mengubahnya di menu **Sistem > Peran & Akses**, termasuk membuat peran baru. Pemilik selalu punya semua izin dan tidak bisa diubah. Setiap pengguna bisa mengubah nama, telepon, username, dan kata sandinya sendiri di **Akun saya**.

| Modul / Fitur                                                   |    `OWNER`     | `OPERATIONAL_MANAGER` | `SALES_ADMIN`  | `FLEET_OFFICER` | `FINANCE` |
| :-------------------------------------------------------------- | :------------: | :-------------------: | :------------: | :-------------: | :-------: |
| Ringkasan (Dashboard & grafik Chart.js sesuai peran)            |       Ya       |          Ya           |       Ya       |       Ya        |    Ya     |
| Kalender jadwal interaktif FullCalendar (`calendar.view`)       |       Ya       |          Ya           |       Ya       |       Ya        |   Tidak   |
| Pencarian cepat lintas entitas sesuai izin                      |       Ya       |          Ya           |       Ya       |       Ya        |    Ya     |
| Lihat daftar dan detail kontrak sewa (`sales.view`)             |       Ya       |          Ya           |       Ya       |       Ya        |    Ya     |
| Buat kontrak sewa baru (`sales.create`)                         |       Ya       |          Ya           |       Ya       |      Tidak      |   Tidak   |
| Batalkan kontrak sebelum keberangkatan (`sales.cancel`)         |       Ya       |          Ya           |       Ya       |      Tidak      |    Ya     |
| Cek ketersediaan 11 armada internal (`availability.view`)       |       Ya       |          Ya           |       Ya       |       Ya        |   Tidak   |
| Lihat daftar dan detail PO Rekanan B2B (`procurement.view`)     |       Ya       |          Ya           |       Ya       |       Ya        |    Ya     |
| Setujui Draft PO Rekanan (`procurement.approve`)                |       Ya       |          Ya           |     Tidak      |      Tidak      |   Tidak   |
| Serah terima fisik unit mitra di garasi (`procurement.receive`) |       Ya       |          Ya           |     Tidak      |       Ya        |   Tidak   |
| Batalkan PO mitra sebelum unit diterima (`procurement.cancel`)  |       Ya       |          Ya           |     Tidak      |      Tidak      |   Tidak   |
| Lihat SPK Jalan, servis, dan log odometer (`fleet.view`)        |       Ya       |          Ya           |     Tidak      |       Ya        |   Tidak   |
| Terbitkan SPK Jalan dan kasbon supir (`fleet.dispatch`)         |       Ya       |          Ya           |     Tidak      |       Ya        |   Tidak   |
| Catat kepulangan unit dan inspeksi odometer (`fleet.return`)    |       Ya       |          Ya           |     Tidak      |       Ya        |   Tidak   |
| Jadwalkan dan selesaikan servis 5.000 KM (`fleet.maintenance`)  |       Ya       |          Ya           |     Tidak      |       Ya        |   Tidak   |
| Validasi pembayaran awal DP 50% / Lunas 100% (`finance.verify_dp`) |       Ya       |         Tidak         |     Tidak      |      Tidak      |    Ya     |
| Lihat faktur piutang dan utang mitra (`finance.view`)           |       Ya       |          Ya           |     Tidak      |      Tidak      |    Ya     |
| Terbitkan faktur tagihan sewa (`finance.invoice`)               |       Ya       |         Tidak         |     Tidak      |      Tidak      |    Ya     |
| Konfirmasi pelunasan faktur 100% (`finance.pay_invoice`)        |       Ya       |         Tidak         |     Tidak      |      Tidak      |    Ya     |
| Lunasi utang titipan sewa mitra (`finance.settle_payable`)      |       Ya       |         Tidak         |     Tidak      |      Tidak      |    Ya     |
| Lihat laporan laba bersih operasional (`finance.profit`)        |       Ya       |          Ya           |     Tidak      |      Tidak      |    Ya     |
| Lihat Jurnal, COA, Pembayaran & Neraca (`accounting.view`)      |       Ya       |          Ya           |     Tidak      |      Tidak      |    Ya     |
| Buat & posting Entri Jurnal Umum (`accounting.manage`)          |       Ya       |         Tidak         |     Tidak      |      Tidak      |    Ya     |
| Master Kategori & Armada: lihat / kelola                        | Lihat & Kelola |    Lihat & Kelola     |     Tidak      |      Lihat      |   Tidak   |
| Master Data Supir (Resmi, Freelance, Tidak Aktif)               | Lihat & Kelola |    Lihat & Kelola     |     Tidak      |      Lihat      |   Tidak   |
| Master Pelanggan: lihat / kelola                                | Lihat & Kelola |    Lihat & Kelola     | Lihat & Kelola |      Tidak      |   Lihat   |
| Master Mitra Rental: lihat / kelola                             | Lihat & Kelola |    Lihat & Kelola     |     Tidak      |      Tidak      |   Lihat   |
| Jejak Audit Sistem (`audit.view`)                               |       Ya       |          Ya           |     Tidak      |      Tidak      |   Tidak   |
| Kelola pengguna (`users.manage`)                                |       Ya       |         Tidak         |     Tidak      |      Tidak      |   Tidak   |
| Kelola peran & izin (`roles.manage`)                            |       Ya       |         Tidak         |     Tidak      |      Tidak      |   Tidak   |
