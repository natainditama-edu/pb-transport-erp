<?php

namespace App\Database\Seeds;

use App\Libraries\IdentityPhotoStorage;
use App\Services\AccountingService;
use App\Services\CustomerService;
use App\Services\FinanceService;
use App\Services\FleetService;
use App\Services\RentalService;
use CodeIgniter\Database\Seeder;
use CodeIgniter\I18n\Time;
use RuntimeException;

/**
 * Sample transactions covering every business scenario, created through the real services so that
 * statuses, vehicle/driver states, document numbers, journals and audit logs stay consistent.
 *
 * Dates are relative to the day the seeder runs (D = today 00:00 WITA); every action happens on
 * D-1 or earlier so nothing is recorded in the future. Steps are queued per scenario, then run in
 * time order with Time::setTestNow() so document numbers follow their dates.
 *
 * Scenario map (contract -> final state):
 *   A  CLOSED          DP 50%, trip, invoice with extra charge, invoice paid later
 *   B  CLOSED          paid 100% upfront, self-drive, return triggers 5,000 km service (then completed)
 *   C  CLOSED          shortage -> partner PO approved, unit received, trip, invoice paid, partner paid (PO CLOSED)
 *   D  IN_TRIP         shortage -> partner unit received, payable still UNPAID (PO UNIT_RECEIVED)
 *   E  IN_TRIP         self-drive, custom deposit (60%)
 *   F  RETURNED        invoice POSTED with discount, receivable PARTIALLY_PAID
 *   G  RETURNED        two units back, invoice not yet issued
 *   H  CONFIRMED       deposit paid, unit RESERVED, waiting for departure
 *   I  AWAITING_DP     new booking, no payment yet
 *   J  CANCELLED       deposit refunded
 *   K  CANCELLED       deposit forfeited
 *   L  CANCELLED       cancelled before any payment
 *   M  CANCELLED       shortage contract cancelled -> its draft PO cancelled with it
 *   N  AWAITING_DP     partner PO still DRAFT
 *   O  CONFIRMED       partner PO APPROVED
 *   P  AWAITING_DP     partner PO cancelled by manager, replacement PO raised with another partner
 * Plus: opening balance journal, completed repair, scheduled tyre change, customers in every
 * verification state (with generated sample ID photos).
 */
class SampleTransactionSeeder extends Seeder
{
    private const OWNER   = 1;
    private const MANAGER = 2;
    private const SALES   = 3;
    private const FLEET   = 4;
    private const FINANCE = 5;

    private const AVANZA = 1;
    private const INNOVA = 2;
    private const HIACE  = 3;

    private Time $today;
    private RentalService $rental;
    private FinanceService $finance;
    private FleetService $fleet;
    private AccountingService $accounting;

    /** @var list<array{0: string, 1: int, 2: callable}> Steps queued by the scenarios, run in time order. */
    private array $steps = [];

    /** @var array<string, mixed> Ids shared between the steps of one scenario. */
    private array $ref = [];

    public function run(): void
    {
        $this->today      = Time::today();
        $this->rental     = new RentalService($this->db);
        $this->finance    = new FinanceService($this->db);
        $this->fleet      = new FleetService($this->db);
        $this->accounting = new AccountingService($this->db);

        $this->seedCustomerIdentities();
        $this->seedOpeningBalance();
        $this->seedHistory();
        $this->seedCurrentOperations();
        $this->seedFutureBookings();
        $this->seedCancellations();
        $this->seedPartnerPoStates();
        $this->seedMaintenance();

        // Run every step in time order so document numbers follow the dates they carry.
        usort($this->steps, static fn (array $x, array $y): int => [$x[0], $x[1]] <=> [$y[0], $y[1]]);

        try {
            foreach ($this->steps as [$stamp, , $action]) {
                Time::setTestNow($stamp);
                $action();
            }
        } finally {
            Time::setTestNow();
        }
    }

    // ---------------------------------------------------------------- customers

    /**
     * 1 and 3 verified with photo, 4 photo uploaded but waiting for verification, 2 no photo yet.
     */
    private function seedCustomerIdentities(): void
    {
        $this->step(-35, '09:00', function (): void {
            $storage   = new IdentityPhotoStorage();
            $customers = new CustomerService($this->db, $storage);

            foreach ([1 => true, 3 => true, 4 => false] as $customerId => $verify) {
                $row  = $this->db->table('customers')->where('id', $customerId)->get()->getRowArray();
                $name = $storage->writeJpeg($this->sampleIdCard((string) $row['name'], (string) $row['identity_number']));
                $this->db->table('customers')->where('id', $customerId)->update(['identity_photo_path' => $name]);

                if ($verify) {
                    $customers->verify($customerId, self::SALES);
                }
            }
        });
    }

    /**
     * A clearly fake ID card image so the upload/verify screens have something to show.
     */
    private function sampleIdCard(string $name, string $nik): \GdImage
    {
        $img   = imagecreatetruecolor(640, 400);
        $bg    = imagecolorallocate($img, 222, 236, 250);
        $ink   = imagecolorallocate($img, 30, 41, 59);
        $red   = imagecolorallocate($img, 190, 30, 36);
        $frame = imagecolorallocate($img, 120, 144, 170);

        imagefill($img, 0, 0, $bg);
        imagerectangle($img, 8, 8, 631, 391, $frame);
        imagefilledrectangle($img, 470, 110, 600, 280, $frame);
        imagestring($img, 5, 24, 24, 'CONTOH KARTU IDENTITAS / SAMPLE ID CARD', $red);
        imagestring($img, 4, 24, 110, 'NIK   : ' . $nik, $ink);
        imagestring($img, 4, 24, 145, 'Nama  : ' . $name, $ink);
        imagestring($img, 4, 24, 180, 'Prov. : BALI', $ink);
        imagestring($img, 3, 24, 350, 'Data fiktif untuk demo PB Transport ERP. Bukan dokumen asli.', $red);

        return $img;
    }

    // ---------------------------------------------------------------- ledger

    private function seedOpeningBalance(): void
    {
        $this->step(-30, '08:00', function (): void {
            $this->accounting->postManualEntry([
                'journal_code'     => 'MISC',
                'entry_date'       => $this->today->subDays(30)->format('Y-m-d'),
                'memo'             => 'Saldo awal kas garasi dan Bank BCA PB Transport',
                'account_id'       => [2, 1, 7],
                'partner_label'    => ['I Putu Sudarsana', 'Garasi Sanur', 'I Putu Sudarsana'],
                'line_description' => ['Setoran saldo awal Bank BCA Operasional', 'Saldo awal Kas Kecil Garasi Sanur', 'Modal awal pemilik PB Transport'],
                'debit'            => [50000000, 10000000, 0],
                'credit'           => [0, 0, 60000000],
            ], self::OWNER);
        });
    }

    // ---------------------------------------------------------------- finished contracts

    private function seedHistory(): void
    {
        // A: DP 50% -> trip -> invoice with overtime -> paid next day -> CLOSED
        $this->step(-21, '10:00', function (): void {
            $this->ref['a'] = $this->order(1, self::AVANZA, 1, 'WITH_DRIVER', [-20, '08:00'], [-19, '20:00'], 'Jemput Bandara Ngurah Rai, tur Ubud.');
        });
        $this->step(-21, '14:00', function (): void {
            $this->deposit($this->ref['a'], 'DP_50', 'TRF-BCA-0001');
        });
        $this->step(-20, '07:30', function (): void {
            $this->ref['aTrips'] = $this->depart($this->ref['a'], [1], 300000, 'FULL');
        });
        $this->step(-19, '20:30', function (): void {
            $this->returnAll($this->ref['aTrips'], [420], 'HALF');
        });
        $this->step(-19, '21:00', function (): void {
            $this->ref['aInv'] = $this->invoice($this->ref['a'], ['extra_charges' => 75000, 'extra_description' => 'Overtime 1 jam']);
        });
        $this->step(-18, '10:00', function (): void {
            $this->finance->payInvoice($this->ref['aInv'], self::FINANCE);
        });

        // B: paid 100% upfront, self-drive; the return crosses 5,000 km -> service scheduled, then done
        $this->step(-17, '09:00', function (): void {
            $this->ref['b'] = $this->order(3, self::INNOVA, 1, 'SELF_DRIVE', [-16, '08:00'], [-14, '08:00'], 'Lepas kunci, area Denpasar.');
        });
        $this->step(-17, '11:00', function (): void {
            $this->deposit($this->ref['b'], 'FULL_100', 'TRF-BCA-0002');
        });
        $this->step(-16, '07:30', function (): void {
            $this->ref['bTrips'] = $this->depart($this->ref['b'], [null], 0, 'FULL');
        });
        $this->step(-14, '08:30', function (): void {
            $this->returnAll($this->ref['bTrips'], [380], 'THREE_QUARTERS');
        });
        $this->step(-14, '09:00', function (): void {
            $this->invoice($this->ref['b']);
        });
        $this->step(-13, '15:00', function (): void {
            $auto = $this->db->table('maintenance_logs')->where('status', 'SCHEDULED')->where('service_type', 'ROUTINE_5000KM')->get()->getRowArray();
            $this->fleet->completeMaintenance((int) $auto['id'], 850000, 'Auto2000 Denpasar', self::FLEET);
        });

        // C: 3 HiAce requested, 2 internal -> partner PO -> approved -> unit received -> trip -> all paid -> PO CLOSED
        $this->step(-13, '09:00', function (): void {
            $this->ref['c'] = $this->order(3, self::HIACE, 3, 'WITH_DRIVER', [-12, '06:00'], [-11, '18:00'], 'Rombongan 40 orang, Kintamani.', 1);
            $this->ref['cPo'] = $this->poOf($this->ref['c']);
        });
        $this->step(-13, '11:00', function (): void {
            $this->rental->approvePartnerPo($this->ref['cPo'], self::MANAGER);
        });
        $this->step(-13, '13:00', function (): void {
            $this->deposit($this->ref['c'], 'DP_50', 'TRF-BCA-0003');
        });
        $this->step(-12, '05:00', function (): void {
            $this->rental->receivePartnerUnit($this->ref['cPo'], 'DK 7788 BT', 'Bodi mulus, ban baru.', self::FLEET);
        });
        $this->step(-12, '05:30', function (): void {
            $this->ref['cTrips'] = $this->depart($this->ref['c'], [2, 3, 6], 450000, 'FULL');
        });
        $this->step(-11, '18:30', function (): void {
            $this->returnAll($this->ref['cTrips'], [210, 205, 215], 'QUARTER');
        });
        $this->step(-11, '19:00', function (): void {
            $this->ref['cInv'] = $this->invoice($this->ref['c']);
        });
        $this->step(-10, '10:00', function (): void {
            $this->finance->payInvoice($this->ref['cInv'], self::FINANCE);
        });
        $this->step(-10, '11:00', function (): void {
            $this->finance->settlePartnerPayable($this->payableOf($this->ref['cPo']), 'TRF-BCA-MITRA-0001', self::FINANCE);
        });

        // F: trip done, invoice posted with discount, balance still open -> RETURNED, AR PARTIALLY_PAID
        $this->step(-7, '10:00', function (): void {
            $this->ref['f'] = $this->order(4, self::INNOVA, 1, 'WITH_DRIVER', [-6, '08:00'], [-5, '20:00'], 'Tur Bedugul dan Tanah Lot.');
        });
        $this->step(-7, '13:00', function (): void {
            $this->deposit($this->ref['f'], 'DP_50', 'TRF-BCA-0004');
        });
        $this->step(-6, '07:30', function (): void {
            $this->ref['fTrips'] = $this->depart($this->ref['f'], [4], 250000, 'FULL');
        });
        $this->step(-5, '21:00', function (): void {
            $this->returnAll($this->ref['fTrips'], [310], 'HALF');
        });
        $this->step(-5, '21:30', function (): void {
            $this->invoice($this->ref['f'], ['discount' => 100000, 'due_date' => $this->today->addDays(2)->format('Y-m-d')]);
        });

        // G: two units back, no invoice yet -> RETURNED (shows in "create invoice" queue)
        $this->step(-4, '10:00', function (): void {
            $this->ref['g'] = $this->order(1, self::AVANZA, 2, 'WITH_DRIVER', [-3, '08:00'], [-2, '18:00'], 'Dua unit untuk keluarga besar.');
        });
        $this->step(-4, '15:00', function (): void {
            $this->deposit($this->ref['g'], 'DP_50', 'TRF-BCA-0005');
        });
        $this->step(-3, '07:30', function (): void {
            $this->ref['gTrips'] = $this->depart($this->ref['g'], [4, 5], 200000, 'FULL');
        });
        $this->step(-2, '19:00', function (): void {
            $this->returnAll($this->ref['gTrips'], [260, 245], 'EMPTY');
        });
    }

    // ---------------------------------------------------------------- on the road now

    private function seedCurrentOperations(): void
    {
        // D: partner unit received, payable UNPAID, all three units on the road
        $this->step(-3, '09:00', function (): void {
            $this->ref['d'] = $this->order(1, self::HIACE, 3, 'WITH_DRIVER', [-1, '06:00'], [1, '18:00'], 'Study tour sekolah, Lovina.', 2);
            $this->ref['dPo'] = $this->poOf($this->ref['d']);
        });
        $this->step(-3, '11:00', function (): void {
            $this->rental->approvePartnerPo($this->ref['dPo'], self::MANAGER);
        });
        $this->step(-3, '14:00', function (): void {
            $this->deposit($this->ref['d'], 'DP_50', 'TRF-BCA-0006');
        });
        $this->step(-2, '17:00', function (): void {
            $this->rental->receivePartnerUnit($this->ref['dPo'], 'DK 4521 FA', 'Lecet halus pintu geser kiri.', self::FLEET);
        });
        $this->step(-1, '06:00', function (): void {
            $this->depart($this->ref['d'], [2, 3, 6], 500000, 'FULL');
        });

        // E: self-drive, custom deposit of 60%
        $this->step(-2, '10:00', function (): void {
            $this->ref['e'] = $this->order(2, self::AVANZA, 1, 'SELF_DRIVE', [-1, '09:00'], [2, '09:00'], 'Lepas kunci, antar ke hotel Sanur.');
        });
        $this->step(-2, '12:00', function (): void {
            $this->deposit($this->ref['e'], 'CUSTOM', 'TRF-BCA-0007', 0.60);
        });
        $this->step(-1, '09:00', function (): void {
            $this->depart($this->ref['e'], [null], 0, 'THREE_QUARTERS');
        });
    }

    // ---------------------------------------------------------------- upcoming

    private function seedFutureBookings(): void
    {
        // H: deposit paid, unit RESERVED
        $this->step(-1, '10:00', function (): void {
            $this->ref['h'] = $this->order(3, self::INNOVA, 1, 'WITH_DRIVER', [3, '08:00'], [3, '20:00'], 'Antar tamu korporat, Nusa Dua.');
        });
        $this->step(-1, '11:00', function (): void {
            $this->deposit($this->ref['h'], 'DP_50', 'TRF-BCA-0008');
        });

        // I: booked, waiting for payment
        $this->step(-1, '12:00', function (): void {
            $this->order(2, self::INNOVA, 1, 'SELF_DRIVE', [5, '08:00'], [6, '08:00'], 'Menunggu transfer DP.');
        });
    }

    // ---------------------------------------------------------------- cancellations

    private function seedCancellations(): void
    {
        // J: deposit refunded
        $this->step(-9, '10:00', function (): void {
            $this->ref['j'] = $this->order(1, self::AVANZA, 1, 'WITH_DRIVER', [7, '08:00'], [8, '08:00']);
        });
        $this->step(-9, '13:00', function (): void {
            $this->deposit($this->ref['j'], 'DP_50', 'TRF-BCA-0009');
        });
        $this->step(-8, '09:00', function (): void {
            $this->rental->cancelOrder($this->ref['j'], 'Pelanggan batal liburan, DP dikembalikan penuh.', 'REFUND', self::SALES);
        });

        // K: deposit forfeited
        $this->step(-8, '10:00', function (): void {
            $this->ref['k'] = $this->order(3, self::INNOVA, 1, 'WITH_DRIVER', [9, '06:00'], [9, '18:00']);
        });
        $this->step(-8, '14:00', function (): void {
            $this->deposit($this->ref['k'], 'DP_50', 'TRF-BCA-0010');
        });
        $this->step(-6, '16:00', function (): void {
            $this->rental->cancelOrder($this->ref['k'], 'Batal kurang dari 3 hari sebelum jalan, DP hangus sesuai syarat sewa.', 'FORFEIT', self::MANAGER);
        });

        // L: cancelled before any payment
        $this->step(-5, '10:00', function (): void {
            $this->ref['l'] = $this->order(2, self::AVANZA, 1, 'SELF_DRIVE', [4, '08:00'], [4, '20:00']);
        });
        $this->step(-4, '10:00', function (): void {
            $this->rental->cancelOrder($this->ref['l'], 'Tidak ada konfirmasi pembayaran 24 jam.', 'REFUND', self::SALES);
        });

        // M: shortage contract cancelled; its draft partner PO is cancelled with it
        $this->step(-6, '10:00', function (): void {
            $this->ref['m'] = $this->order(4, self::HIACE, 3, 'WITH_DRIVER', [10, '06:00'], [11, '18:00'], null, 1);
        });
        $this->step(-5, '09:00', function (): void {
            $this->rental->cancelOrder($this->ref['m'], 'Acara rombongan ditunda.', 'REFUND', self::SALES);
        });
    }

    // ---------------------------------------------------------------- partner PO states

    private function seedPartnerPoStates(): void
    {
        // N: PO still DRAFT
        $this->step(-2, '09:00', function (): void {
            $this->order(1, self::HIACE, 3, 'WITH_DRIVER', [12, '06:00'], [13, '18:00'], 'Menunggu DP dan persetujuan PO.', 1);
        });

        // O: PO APPROVED, contract CONFIRMED
        $this->step(-2, '10:00', function (): void {
            $this->ref['o'] = $this->order(3, self::HIACE, 3, 'WITH_DRIVER', [14, '06:00'], [15, '18:00'], 'Outing kantor, Bedugul.', 2);
        });
        $this->step(-1, '09:00', function (): void {
            $this->rental->approvePartnerPo($this->poOf($this->ref['o']), self::MANAGER);
        });
        $this->step(-1, '13:00', function (): void {
            $this->deposit($this->ref['o'], 'DP_50', 'TRF-BCA-0011');
        });

        // P: approved PO cancelled by the manager, replacement PO raised with the other partner
        $this->step(-3, '10:00', function (): void {
            $this->ref['p'] = $this->order(4, self::HIACE, 3, 'WITH_DRIVER', [16, '06:00'], [17, '18:00'], 'Rombongan pernikahan.', 1);
        });
        $this->step(-3, '11:00', function (): void {
            $this->rental->approvePartnerPo($this->poOf($this->ref['p']), self::MANAGER);
        });
        $this->step(-2, '15:00', function (): void {
            $this->rental->cancelPartnerPo($this->poOf($this->ref['p']), 'Mitra tidak punya HiAce kosong di tanggal ini.', 2, self::MANAGER);
        });
    }

    // ---------------------------------------------------------------- maintenance

    private function seedMaintenance(): void
    {
        // Completed repair from last month
        $this->step(-25, '08:00', function (): void {
            $this->ref['repair'] = $this->fleet->scheduleManualMaintenance([
                'vehicle_id'    => 2,
                'service_type'  => 'REPAIR',
                'service_date'  => $this->today->subDays(25)->format('Y-m-d'),
                'workshop_name' => 'Bengkel Sanur Jaya',
                'service_cost'  => 650000,
                'description'   => 'Ganti kampas rem depan dan perbaikan lampu sein.',
            ], self::FLEET);
        });
        $this->step(-25, '16:00', function (): void {
            $this->fleet->completeMaintenance($this->ref['repair'], 650000, 'Bengkel Sanur Jaya', self::FLEET);
        });

        // Scheduled tyre change: vehicle stays in MAINTENANCE until completed
        $this->step(-1, '16:00', function (): void {
            $this->fleet->scheduleManualMaintenance([
                'vehicle_id'    => 9,
                'service_type'  => 'TIRE_REPLACEMENT',
                'service_date'  => $this->today->addDays(1)->format('Y-m-d'),
                'workshop_name' => 'Auto2000 Denpasar',
                'service_cost'  => 2400000,
                'description'   => 'Ganti 4 ban, tapak sudah di bawah batas aman.',
            ], self::FLEET);
        });
    }

    // ---------------------------------------------------------------- helpers

    /** Queue an action to run with the application clock at D+$dayOffset $time (WITA). */
    private function step(int $dayOffset, string $time, callable $action): void
    {
        $this->steps[] = [$this->stamp($dayOffset, $time), count($this->steps), $action];
    }

    private function stamp(int $dayOffset, string $time): string
    {
        return $this->today->addDays($dayOffset)->format('Y-m-d') . ' ' . $time . ':00';
    }

    /**
     * @param array{0: int, 1: string} $start
     * @param array{0: int, 1: string} $end
     */
    private function order(int $customerId, int $categoryId, int $qty, string $serviceType, array $start, array $end, ?string $notes = null, ?int $vendorId = null): int
    {
        $result = $this->rental->createOrder([
            'customer_id'       => $customerId,
            'category_id'       => $categoryId,
            'requested_qty'     => $qty,
            'service_type'      => $serviceType,
            'start_datetime'    => $this->stamp(...$start),
            'end_datetime'      => $this->stamp(...$end),
            'notes'             => $notes,
            'partner_vendor_id' => $vendorId,
        ], self::SALES);

        return (int) $result['order_id'];
    }

    private function deposit(int $orderId, string $mode, string $reference, ?float $share = null): void
    {
        $amount = null;
        if ($share !== null) {
            $total  = (float) $this->db->table('rental_orders')->select('total_amount')->where('id', $orderId)->get()->getRow()->total_amount;
            $amount = round($total * $share, -3);
        }
        $this->finance->verifyDownPayment($orderId, $amount, $reference, self::FINANCE, $mode);
    }

    /**
     * Issue one dispatch per allocated unit, in order-item order.
     *
     * @param list<int|null> $driverIds
     * @return list<int> dispatch ids
     */
    private function depart(int $orderId, array $driverIds, float $allowance, string $fuel): array
    {
        $vehicleIds = array_map('intval', array_column(
            $this->db->table('rental_order_items')->select('vehicle_id')->where('rental_order_id', $orderId)
                ->where('vehicle_id IS NOT NULL', null, false)->orderBy('id', 'ASC')->get()->getResultArray(),
            'vehicle_id'
        ));
        if (count($vehicleIds) !== count($driverIds)) {
            throw new RuntimeException("Order {$orderId}: expected " . count($driverIds) . ' units, found ' . count($vehicleIds));
        }

        $ids = [];
        foreach ($vehicleIds as $i => $vehicleId) {
            $ids[] = $this->fleet->issueDispatch([
                'rental_order_id'       => $orderId,
                'vehicle_id'            => $vehicleId,
                'driver_id'             => $driverIds[$i],
                'operational_allowance' => $driverIds[$i] === null ? 0 : $allowance,
                'departure_odometer'    => 0,
                'fuel_level'            => $fuel,
            ], self::FLEET);
        }

        return $ids;
    }

    /**
     * @param list<int> $dispatchIds
     * @param list<int> $tripKm
     */
    private function returnAll(array $dispatchIds, array $tripKm, string $fuel): void
    {
        foreach ($dispatchIds as $i => $dispatchId) {
            $departure = $this->db->table('vehicle_checklists')->select('odometer_reading')
                ->where('trip_dispatch_id', $dispatchId)->where('checklist_type', 'DEPARTURE')->get()->getRow();

            $this->fleet->completeReturn([
                'trip_dispatch_id' => $dispatchId,
                'return_odometer'  => (int) $departure->odometer_reading + $tripKm[$i],
                'fuel_level'       => $fuel,
                'body_condition'   => 'Bodi dan interior baik.',
                'return_notes'     => 'Kunci dan STNK lengkap.',
            ], self::FLEET);
        }
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function invoice(int $orderId, array $extra = []): int
    {
        return $this->finance->createAndPostInvoice(['rental_order_id' => $orderId] + $extra, self::FINANCE);
    }

    private function poOf(int $orderId): int
    {
        return (int) $this->db->table('partner_pos')->select('id')->where('rental_order_id', $orderId)
            ->whereIn('status', ['DRAFT', 'APPROVED'])->orderBy('id', 'DESC')->get()->getRow()->id;
    }

    private function payableOf(int $poId): int
    {
        return (int) $this->db->table('partner_payables')->select('id')->where('partner_po_id', $poId)->get()->getRow()->id;
    }
}
