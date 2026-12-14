<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SampleTransactionSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // 1. Rental Orders: 30 hours each at hourly rate (Innova + Driver = Rp 75.000/jam -> Rp 2.250.000; HiAce + Driver = Rp 115.000/jam x 30 jam x 3 unit = Rp 10.350.000)
        $this->db->table('rental_orders')->insertBatch([
            [
                'id'             => 1,
                'order_number'   => 'RO-202612-0001',
                'customer_id'    => 1,
                'user_id'        => 3,
                'order_date'     => '2026-12-05',
                'service_type'   => 'WITH_DRIVER',
                'start_datetime' => '2026-12-06 08:00:00',
                'end_datetime'   => '2026-12-07 14:00:00',
                'duration_hours' => 30,
                'total_amount'   => 2250000.00,
                'dp_amount'      => 1125000.00,
                'balance_due'    => 1125000.00,
                'status'         => 'IN_TRIP',
                'cancel_reason'  => null,
                'cancelled_at'   => null,
                'notes'          => 'Tour Kintamani, Bedugul & Tanah Lot | Ref DP: BCA-120509',
                'created_at'     => '2026-12-05 09:15:00',
                'updated_at'     => '2026-12-06 07:30:00',
            ],
            [
                'id'             => 2,
                'order_number'   => 'RO-202611-0001',
                'customer_id'    => 2,
                'user_id'        => 3,
                'order_date'     => '2026-11-13',
                'service_type'   => 'WITH_DRIVER',
                'start_datetime' => '2026-11-14 08:00:00',
                'end_datetime'   => '2026-11-15 14:00:00',
                'duration_hours' => 30,
                'total_amount'   => 2250000.00,
                'dp_amount'      => 1125000.00,
                'balance_due'    => 0.00,
                'status'         => 'CLOSED',
                'cancel_reason'  => null,
                'cancelled_at'   => null,
                'notes'          => 'Jemput Bandara Ngurah Rai ke Sanur & Uluwatu | Ref DP: BCA-111310',
                'created_at'     => '2026-11-13 10:00:00',
                'updated_at'     => '2026-11-15 16:00:00',
            ],
            [
                'id'             => 3,
                'order_number'   => 'RO-202612-0002',
                'customer_id'    => 3,
                'user_id'        => 3,
                'order_date'     => '2026-12-06',
                'service_type'   => 'WITH_DRIVER',
                'start_datetime' => '2026-12-16 08:00:00',
                'end_datetime'   => '2026-12-17 14:00:00',
                'duration_hours' => 30,
                'total_amount'   => 10350000.00,
                'dp_amount'      => 0.00,
                'balance_due'    => 10350000.00,
                'status'         => 'AWAITING_DP',
                'cancel_reason'  => null,
                'cancelled_at'   => null,
                'notes'          => 'Rombongan konferensi 40 peserta Sanur - Nusa Dua (3 unit HiAce)',
                'created_at'     => '2026-12-06 14:20:00',
                'updated_at'     => '2026-12-06 14:20:00',
            ],
        ]);

        $this->db->table('rental_order_items')->insertBatch([
            ['id' => 1, 'rental_order_id' => 1, 'vehicle_id' => 7,    'category_id' => 2, 'is_partner_fleet' => 0, 'hourly_rate' => 75000.00,  'subtotal' => 2250000.00, 'notes' => 'DK 1202 PB (Innova Reborn 2.4 G AT)',        'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'rental_order_id' => 2, 'vehicle_id' => 8,    'category_id' => 2, 'is_partner_fleet' => 0, 'hourly_rate' => 75000.00,  'subtotal' => 2250000.00, 'notes' => 'DK 1203 PB (Innova Reborn 2.4 Venturer AT)', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'rental_order_id' => 3, 'vehicle_id' => 10,   'category_id' => 3, 'is_partner_fleet' => 0, 'hourly_rate' => 115000.00, 'subtotal' => 3450000.00, 'notes' => 'DK 1301 PB (HiAce Commuter 2.5 MT)',         'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'rental_order_id' => 3, 'vehicle_id' => 11,   'category_id' => 3, 'is_partner_fleet' => 0, 'hourly_rate' => 115000.00, 'subtotal' => 3450000.00, 'notes' => 'DK 1302 PB (HiAce Commuter 2.5 MT)',         'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'rental_order_id' => 3, 'vehicle_id' => null, 'category_id' => 3, 'is_partner_fleet' => 1, 'hourly_rate' => 115000.00, 'subtotal' => 3450000.00, 'notes' => 'Unit sub-rental mitra (HiAce Commuter)',     'created_at' => $now, 'updated_at' => $now],
        ]);

        // Auto-drafted Partner PO for Order #3 (1 overflow HiAce unit x 30 hours x Rp 81.000/jam = Rp 2.430.000)
        $this->db->table('partner_pos')->insert([
            'id'              => 1,
            'po_number'       => 'PO-202612-0001',
            'rental_order_id' => 3,
            'vendor_id'       => 1,
            'po_date'         => '2026-12-06',
            'start_datetime'  => '2026-12-16 08:00:00',
            'end_datetime'    => '2026-12-17 14:00:00',
            'total_cost'      => 2430000.00,
            'status'          => 'DRAFT',
            'notes'           => 'Kekurangan 1 unit HiAce Commuter untuk kontrak RO-202612-0002',
            'created_at'      => '2026-12-06 14:20:00',
            'updated_at'      => '2026-12-06 14:20:00',
        ]);

        $this->db->table('partner_po_items')->insert([
            'id'                     => 1,
            'partner_po_id'          => 1,
            'category_id'            => 3,
            'requested_qty'          => 1,
            'cost_rate'              => 81000.00,
            'subtotal'               => 2430000.00,
            'received_police_number' => null,
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);

        // Dispatches with single unified operational_allowance
        $this->db->table('trip_dispatches')->insertBatch([
            [
                'id'                    => 1,
                'dispatch_number'       => 'SPK-202612-0001',
                'rental_order_id'       => 1,
                'vehicle_id'            => 7,
                'driver_id'             => 1,
                'departure_datetime'    => '2026-12-06 07:30:00',
                'return_datetime'       => null,
                'operational_allowance' => 400000.00,
                'status'                => 'ISSUED',
                'notes'                 => 'Uang jalan operasional Rp 400.000 diserahkan ke I Wayan Sudira',
                'created_at'            => '2026-12-06 07:30:00',
                'updated_at'            => '2026-12-06 07:30:00',
            ],
            [
                'id'                    => 2,
                'dispatch_number'       => 'SPK-202611-0001',
                'rental_order_id'       => 2,
                'vehicle_id'            => 8,
                'driver_id'             => 2,
                'departure_datetime'    => '2026-11-14 07:30:00',
                'return_datetime'       => '2026-11-15 14:15:00',
                'operational_allowance' => 350000.00,
                'status'                => 'COMPLETED',
                'notes'                 => 'Perjalanan selesai tepat waktu | Kembali: Kunci dan STNK utuh',
                'created_at'            => '2026-11-14 07:30:00',
                'updated_at'            => '2026-11-15 14:15:00',
            ],
        ]);

        $this->db->table('vehicle_checklists')->insertBatch([
            [
                'id'                   => 1,
                'trip_dispatch_id'     => 1,
                'checklist_type'       => 'DEPARTURE',
                'fuel_level'           => 'FULL',
                'odometer_reading'     => 53900,
                'body_condition_notes' => 'Bodi bersih, ban serep, STNK, dan dongkrak lengkap.',
                'body_damage_photos'   => null,
                'inspector_user_id'    => 4,
                'inspected_at'         => '2026-12-06 07:15:00',
                'created_at'           => '2026-12-06 07:15:00',
                'updated_at'           => '2026-12-06 07:15:00',
            ],
            [
                'id'                   => 2,
                'trip_dispatch_id'     => 2,
                'checklist_type'       => 'DEPARTURE',
                'fuel_level'           => 'FULL',
                'odometer_reading'     => 37880,
                'body_condition_notes' => 'Bodi mulus, AC dingin, kelengkapan lengkap.',
                'body_damage_photos'   => null,
                'inspector_user_id'    => 4,
                'inspected_at'         => '2026-11-14 07:15:00',
                'created_at'           => '2026-11-14 07:15:00',
                'updated_at'           => '2026-11-14 07:15:00',
            ],
            [
                'id'                   => 3,
                'trip_dispatch_id'     => 2,
                'checklist_type'       => 'RETURN',
                'fuel_level'           => 'FULL',
                'odometer_reading'     => 38200,
                'body_condition_notes' => 'Bodi utuh tanpa goresan baru, kabin bersih.',
                'body_damage_photos'   => null,
                'inspector_user_id'    => 4,
                'inspected_at'         => '2026-11-15 14:15:00',
                'created_at'           => '2026-11-15 14:15:00',
                'updated_at'           => '2026-11-15 14:15:00',
            ],
        ]);

        $this->db->table('odometer_logs')->insert([
            'id'                => 1,
            'vehicle_id'        => 8,
            'trip_dispatch_id'  => 2,
            'previous_km'       => 37880,
            'current_km'        => 38200,
            'trip_km'           => 320,
            'logged_at'         => '2026-11-15 14:15:00',
            'logged_by_user_id' => 4,
            'created_at'        => '2026-11-15 14:15:00',
        ]);

        $this->db->table('maintenance_logs')->insert([
            'id'              => 1,
            'vehicle_id'      => 1,
            'odometer_log_id' => null,
            'service_date'    => '2026-11-20',
            'service_type'    => 'ROUTINE_5000KM',
            'km_at_service'   => 40000,
            'workshop_name'   => 'Auto2000 Denpasar',
            'service_cost'    => 850000.00,
            'description'     => 'Ganti oli mesin TMO, filter oli, dan rotasi keempat roda.',
            'status'          => 'COMPLETED',
            'created_at'      => '2026-11-20 11:00:00',
            'updated_at'      => '2026-11-20 15:30:00',
        ]);

        // Invoices & AR
        $this->db->table('invoices')->insertBatch([
            [
                'id'              => 1,
                'invoice_number'  => 'INV-202612-0001',
                'rental_order_id' => 1,
                'customer_id'     => 1,
                'invoice_date'    => '2026-12-06',
                'due_date'        => '2026-12-09',
                'subtotal'        => 2250000.00,
                'discount'        => 0.00,
                'tax'             => 0.00,
                'grand_total'     => 2250000.00,
                'paid_amount'     => 1125000.00,
                'balance_due'     => 1125000.00,
                'status'          => 'POSTED',
                'created_at'      => '2026-12-06 08:00:00',
                'updated_at'      => '2026-12-06 08:00:00',
            ],
            [
                'id'              => 2,
                'invoice_number'  => 'INV-202611-0001',
                'rental_order_id' => 2,
                'customer_id'     => 2,
                'invoice_date'    => '2026-11-15',
                'due_date'        => '2026-11-16',
                'subtotal'        => 2250000.00,
                'discount'        => 0.00,
                'tax'             => 0.00,
                'grand_total'     => 2250000.00,
                'paid_amount'     => 2250000.00,
                'balance_due'     => 0.00,
                'status'          => 'PAID',
                'created_at'      => '2026-11-15 15:00:00',
                'updated_at'      => '2026-11-15 16:00:00',
            ],
        ]);

        $this->db->table('invoice_items')->insertBatch([
            ['id' => 1, 'invoice_id' => 1, 'item_description' => 'Innova Reborn - Dengan Supir Resmi (30 Jam)', 'qty' => 30, 'unit_price' => 75000.00, 'subtotal' => 2250000.00, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'invoice_id' => 2, 'item_description' => 'Innova Reborn - Dengan Supir Resmi (30 Jam)', 'qty' => 30, 'unit_price' => 75000.00, 'subtotal' => 2250000.00, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('account_receivables')->insertBatch([
            ['id' => 1, 'invoice_id' => 1, 'customer_id' => 1, 'total_receivable' => 2250000.00, 'amount_paid' => 1125000.00, 'remaining_balance' => 1125000.00, 'status' => 'PARTIALLY_PAID', 'last_payment_date' => '2026-12-05', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'invoice_id' => 2, 'customer_id' => 2, 'total_receivable' => 2250000.00, 'amount_paid' => 2250000.00, 'remaining_balance' => 0.00,       'status' => 'PAID',          'last_payment_date' => '2026-11-15', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Reconciled Double-Entry Journal Entries (Debit == Credit on every entry)
        $this->db->table('journal_entries')->insertBatch([
            ['id' => 1, 'entry_number' => 'JRN-202610-0001', 'journal_id' => 5, 'entry_date' => '2026-10-01', 'reference_type' => 'MANUAL',           'reference_id' => 1, 'memo' => 'Saldo awal kas garasi dan Bank BCA PB Transport', 'total_debit' => 60000000.00, 'total_credit' => 60000000.00, 'status' => 'POSTED', 'posted_by_user_id' => 1, 'posted_at' => '2026-10-01 08:00:00', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'entry_number' => 'JRN-202611-0001', 'journal_id' => 3, 'entry_date' => '2026-11-13', 'reference_type' => 'RENTAL_ORDER',    'reference_id' => 2, 'memo' => 'Penerimaan DP 50% kontrak RO-202611-0001',        'total_debit' => 1125000.00,  'total_credit' => 1125000.00,  'status' => 'POSTED', 'posted_by_user_id' => 5, 'posted_at' => '2026-11-13 10:30:00', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'entry_number' => 'JRN-202611-0002', 'journal_id' => 4, 'entry_date' => '2026-11-14', 'reference_type' => 'TRIP_DISPATCH',  'reference_id' => 2, 'memo' => 'Pencairan uang jalan supir SPK-202611-0001',      'total_debit' => 350000.00,   'total_credit' => 350000.00,   'status' => 'POSTED', 'posted_by_user_id' => 4, 'posted_at' => '2026-11-14 07:30:00', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'entry_number' => 'JRN-202611-0003', 'journal_id' => 1, 'entry_date' => '2026-11-15', 'reference_type' => 'INVOICE',         'reference_id' => 2, 'memo' => 'Pengakuan pendapatan faktur INV-202611-0001',     'total_debit' => 2250000.00,  'total_credit' => 2250000.00,  'status' => 'POSTED', 'posted_by_user_id' => 5, 'posted_at' => '2026-11-15 15:00:00', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'entry_number' => 'JRN-202611-0004', 'journal_id' => 3, 'entry_date' => '2026-11-15', 'reference_type' => 'INVOICE',         'reference_id' => 2, 'memo' => 'Pelunasan piutang faktur INV-202611-0001',        'total_debit' => 1125000.00,  'total_credit' => 1125000.00,  'status' => 'POSTED', 'posted_by_user_id' => 5, 'posted_at' => '2026-11-15 16:00:00', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'entry_number' => 'JRN-202611-0005', 'journal_id' => 3, 'entry_date' => '2026-11-20', 'reference_type' => 'MAINTENANCE', 'reference_id' => 1, 'memo' => 'Biaya servis berkala 40.000 KM DK 1101 PB',       'total_debit' => 850000.00,   'total_credit' => 850000.00,   'status' => 'POSTED', 'posted_by_user_id' => 5, 'posted_at' => '2026-11-20 15:30:00', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'entry_number' => 'JRN-202612-0001', 'journal_id' => 3, 'entry_date' => '2026-12-05', 'reference_type' => 'RENTAL_ORDER',    'reference_id' => 1, 'memo' => 'Penerimaan DP 50% kontrak RO-202612-0001',        'total_debit' => 1125000.00,  'total_credit' => 1125000.00,  'status' => 'POSTED', 'posted_by_user_id' => 5, 'posted_at' => '2026-12-05 11:00:00', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 8, 'entry_number' => 'JRN-202612-0002', 'journal_id' => 4, 'entry_date' => '2026-12-06', 'reference_type' => 'TRIP_DISPATCH',  'reference_id' => 1, 'memo' => 'Pencairan uang jalan supir SPK-202612-0001',      'total_debit' => 400000.00,   'total_credit' => 400000.00,   'status' => 'POSTED', 'posted_by_user_id' => 4, 'posted_at' => '2026-12-06 07:30:00', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 9, 'entry_number' => 'JRN-202612-0003', 'journal_id' => 1, 'entry_date' => '2026-12-06', 'reference_type' => 'INVOICE',         'reference_id' => 1, 'memo' => 'Pengakuan pendapatan faktur INV-202612-0001',     'total_debit' => 2250000.00,  'total_credit' => 2250000.00,  'status' => 'POSTED', 'posted_by_user_id' => 5, 'posted_at' => '2026-12-06 08:00:00', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('journal_items')->insertBatch([
            ['journal_entry_id' => 1, 'account_id' => 2,  'partner_label' => 'I Putu Sudarsana',  'line_description' => 'Setoran saldo awal Bank BCA Operasional', 'debit' => 50000000.00, 'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 1, 'account_id' => 1,  'partner_label' => 'Garasi Sanur',      'line_description' => 'Saldo awal Kas Kecil Garasi Sanur',       'debit' => 10000000.00, 'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 1, 'account_id' => 7,  'partner_label' => 'I Putu Sudarsana',  'line_description' => 'Modal awal pemilik PB Transport',         'debit' => 0.00,        'credit' => 60000000.00, 'created_at' => $now, 'updated_at' => $now],

            ['journal_entry_id' => 2, 'account_id' => 2,  'partner_label' => 'Ayu Wulandari',     'line_description' => 'DP 50% RO-202611-0001 via Bank BCA',      'debit' => 1125000.00,  'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 2, 'account_id' => 6,  'partner_label' => 'Ayu Wulandari',     'line_description' => 'Titipan uang muka sewa RO-202611-0001',   'debit' => 0.00,        'credit' => 1125000.00,  'created_at' => $now, 'updated_at' => $now],

            ['journal_entry_id' => 3, 'account_id' => 11, 'partner_label' => 'I Made Kariasa',    'line_description' => 'Uang jalan operasional SPK-202611-0001',  'debit' => 350000.00,   'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 3, 'account_id' => 1,  'partner_label' => 'I Made Kariasa',    'line_description' => 'Pengeluaran kas garasi SPK-202611-0001',  'debit' => 0.00,        'credit' => 350000.00,   'created_at' => $now, 'updated_at' => $now],

            ['journal_entry_id' => 4, 'account_id' => 3,  'partner_label' => 'Ayu Wulandari',     'line_description' => 'Piutang sisa sewa INV-202611-0001',       'debit' => 1125000.00,  'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 4, 'account_id' => 6,  'partner_label' => 'Ayu Wulandari',     'line_description' => 'Reklasifikasi DP ke pendapatan',          'debit' => 1125000.00,  'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 4, 'account_id' => 8,  'partner_label' => 'Ayu Wulandari',     'line_description' => 'Pendapatan sewa armada INV-202611-0001',  'debit' => 0.00,        'credit' => 2250000.00,  'created_at' => $now, 'updated_at' => $now],

            ['journal_entry_id' => 5, 'account_id' => 2,  'partner_label' => 'Ayu Wulandari',     'line_description' => 'Pelunasan masuk Bank BCA INV-202611-0001','debit' => 1125000.00,  'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 5, 'account_id' => 3,  'partner_label' => 'Ayu Wulandari',     'line_description' => 'Pelunasan piutang usaha INV-202611-0001', 'debit' => 0.00,        'credit' => 1125000.00,  'created_at' => $now, 'updated_at' => $now],

            ['journal_entry_id' => 6, 'account_id' => 12, 'partner_label' => 'Auto2000 Denpasar', 'line_description' => 'Servis berkala 5.000 KM DK 1101 PB',      'debit' => 850000.00,   'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 6, 'account_id' => 2,  'partner_label' => 'Auto2000 Denpasar', 'line_description' => 'Pembayaran bengkel via Bank BCA',         'debit' => 0.00,        'credit' => 850000.00,   'created_at' => $now, 'updated_at' => $now],

            ['journal_entry_id' => 7, 'account_id' => 2,  'partner_label' => 'Bambang Prasetyo',  'line_description' => 'DP 50% RO-202612-0001 via Bank BCA',      'debit' => 1125000.00,  'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 7, 'account_id' => 6,  'partner_label' => 'Bambang Prasetyo',  'line_description' => 'Titipan uang muka sewa RO-202612-0001',   'debit' => 0.00,        'credit' => 1125000.00,  'created_at' => $now, 'updated_at' => $now],

            ['journal_entry_id' => 8, 'account_id' => 11, 'partner_label' => 'I Wayan Sudira',    'line_description' => 'Uang jalan operasional SPK-202612-0001',  'debit' => 400000.00,   'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 8, 'account_id' => 1,  'partner_label' => 'I Wayan Sudira',    'line_description' => 'Pengeluaran kas garasi SPK-202612-0001',  'debit' => 0.00,        'credit' => 400000.00,   'created_at' => $now, 'updated_at' => $now],

            ['journal_entry_id' => 9, 'account_id' => 3,  'partner_label' => 'Bambang Prasetyo',  'line_description' => 'Piutang sisa sewa INV-202612-0001',       'debit' => 1125000.00,  'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 9, 'account_id' => 6,  'partner_label' => 'Bambang Prasetyo',  'line_description' => 'Reklasifikasi DP ke pendapatan',          'debit' => 1125000.00,  'credit' => 0.00,        'created_at' => $now, 'updated_at' => $now],
            ['journal_entry_id' => 9, 'account_id' => 8,  'partner_label' => 'Bambang Prasetyo',  'line_description' => 'Pendapatan sewa armada INV-202612-0001',  'debit' => 0.00,        'credit' => 2250000.00,  'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('account_payments')->insertBatch([
            ['id' => 1, 'payment_number' => 'PAY-202611-0001', 'payment_type' => 'INBOUND',  'payment_method' => 'BANK_TRANSFER', 'payment_date' => '2026-11-13', 'amount' => 1125000.00, 'reference_type' => 'RENTAL_ORDER_DEPOSIT', 'reference_id' => 2, 'partner_name' => 'Ayu Wulandari',     'payment_reference' => 'BCA-111310',   'journal_entry_id' => 2, 'recorded_by_user_id' => 5, 'notes' => 'DP 50% RO-202611-0001',          'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'payment_number' => 'PAY-202611-0002', 'payment_type' => 'OUTBOUND', 'payment_method' => 'CASH',          'payment_date' => '2026-11-14', 'amount' => 350000.00,  'reference_type' => 'DISPATCH_CASH_ADVANCE', 'reference_id' => 2, 'partner_name' => 'I Made Kariasa',    'payment_reference' => 'KAS-SPK-1101', 'journal_entry_id' => 3, 'recorded_by_user_id' => 4, 'notes' => 'Uang jalan SPK-202611-0001',     'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'payment_number' => 'PAY-202611-0003', 'payment_type' => 'INBOUND',  'payment_method' => 'BANK_TRANSFER', 'payment_date' => '2026-11-15', 'amount' => 1125000.00, 'reference_type' => 'INVOICE',         'reference_id' => 2, 'partner_name' => 'Ayu Wulandari',     'payment_reference' => 'BCA-111516',   'journal_entry_id' => 5, 'recorded_by_user_id' => 5, 'notes' => 'Pelunasan INV-202611-0001',      'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'payment_number' => 'PAY-202611-0004', 'payment_type' => 'OUTBOUND', 'payment_method' => 'BANK_TRANSFER', 'payment_date' => '2026-11-20', 'amount' => 850000.00,  'reference_type' => 'MAINTENANCE',     'reference_id' => 1, 'partner_name' => 'Auto2000 Denpasar', 'payment_reference' => 'BCA-SRV-1120', 'journal_entry_id' => 6, 'recorded_by_user_id' => 5, 'notes' => 'Servis 40.000 KM DK 1101 PB',    'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'payment_number' => 'PAY-202612-0001', 'payment_type' => 'INBOUND',  'payment_method' => 'BANK_TRANSFER', 'payment_date' => '2026-12-05', 'amount' => 1125000.00, 'reference_type' => 'RENTAL_ORDER_DEPOSIT', 'reference_id' => 1, 'partner_name' => 'Bambang Prasetyo',  'payment_reference' => 'BCA-120509',   'journal_entry_id' => 7, 'recorded_by_user_id' => 5, 'notes' => 'DP 50% RO-202612-0001',          'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'payment_number' => 'PAY-202612-0002', 'payment_type' => 'OUTBOUND', 'payment_method' => 'CASH',          'payment_date' => '2026-12-06', 'amount' => 400000.00,  'reference_type' => 'DISPATCH_CASH_ADVANCE', 'reference_id' => 1, 'partner_name' => 'I Wayan Sudira',    'payment_reference' => 'KAS-SPK-1201', 'journal_entry_id' => 8, 'recorded_by_user_id' => 4, 'notes' => 'Uang jalan SPK-202612-0001',     'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('activity_logs')->insertBatch([
            ['id' => 1, 'user_id' => 3, 'action' => 'CREATE_ORDER',        'entity_name' => 'rental_orders',   'entity_id' => 1, 'old_values' => null,                    'new_values' => '{"order_number":"RO-202612-0001","status":"AWAITING_DP","duration_hours":30,"total_amount":2250000}', 'ip_address' => '192.168.1.15', 'user_agent' => 'PB-Transport-Desktop', 'created_at' => '2026-12-05 09:15:00'],
            ['id' => 2, 'user_id' => 5, 'action' => 'VERIFY_DP_CONFIRM',   'entity_name' => 'rental_orders',   'entity_id' => 1, 'old_values' => '{"status":"AWAITING_DP"}', 'new_values' => '{"status":"CONFIRMED","dp_amount":1125000}',                                                       'ip_address' => '192.168.1.18', 'user_agent' => 'PB-Transport-Desktop', 'created_at' => '2026-12-05 11:00:00'],
            ['id' => 3, 'user_id' => 4, 'action' => 'ISSUE_SPK_DEPARTURE', 'entity_name' => 'trip_dispatches', 'entity_id' => 1, 'old_values' => null,                    'new_values' => '{"dispatch_number":"SPK-202612-0001","status":"ISSUED","driver_id":1}',                             'ip_address' => '192.168.1.20', 'user_agent' => 'PB-Transport-Tablet',  'created_at' => '2026-12-06 07:30:00'],
            ['id' => 4, 'user_id' => 3, 'action' => 'CREATE_ORDER',        'entity_name' => 'rental_orders',   'entity_id' => 3, 'old_values' => null,                    'new_values' => '{"order_number":"RO-202612-0002","status":"AWAITING_DP","shortage_qty":1}',                            'ip_address' => '192.168.1.15', 'user_agent' => 'PB-Transport-Desktop', 'created_at' => '2026-12-06 14:20:00'],
        ]);
    }
}
