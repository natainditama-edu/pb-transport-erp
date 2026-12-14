<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DomainException;

class RentalService
{
  private BaseConnection $db;

  public function __construct(?BaseConnection $db = null)
  {
    $this->db = $db ?? Database::connect();
  }

  /**
   * Evaluate availability of the 11 internal vehicles for a requested window.
   * Overlap condition uses: existing.start < requested.end AND existing.end > requested.start.
   *
   * @return list<array<string, mixed>>
   */
  public function getInternalFleetAvailability(string $startDatetime, string $endDatetime, ?int $categoryId = null): array
  {
    $builder = $this->db->table('vehicles v')
      ->select('v.*, vc.category_name, vc.seat_capacity, vc.base_daily_rate')
      ->join('vehicle_categories vc', 'vc.id = v.category_id')
      ->where('v.ownership_status', 'INTERNAL')
      ->where('v.deleted_at', null)
      ->orderBy('v.id', 'ASC');

    if ($categoryId !== null && $categoryId > 0) {
      $builder->where('v.category_id', $categoryId);
    }

    $vehicles = $builder->get()->getResultArray();

    $overlapRows = $this->db->table('rental_order_items roi')
      ->select('roi.vehicle_id, ro.id as rental_order_id, ro.order_number, ro.status, ro.start_datetime, ro.end_datetime')
      ->join('rental_orders ro', 'ro.id = roi.rental_order_id')
      ->where('roi.vehicle_id IS NOT NULL', null, false)
      ->whereIn('ro.status', ['Reserved', 'Confirmed', 'InTrip'])
      ->where('ro.start_datetime <', $endDatetime)
      ->where('ro.end_datetime >', $startDatetime)
      ->get()
      ->getResultArray();

    $conflictsByVehicle = [];
    foreach ($overlapRows as $row) {
      $conflictsByVehicle[(int) $row['vehicle_id']][] = $row;
    }

    foreach ($vehicles as &$v) {
      $vid = (int) $v['id'];
      $conflicts = $conflictsByVehicle[$vid] ?? [];
      $inMaintenance = ($v['status'] === 'MAINTENANCE');
      $v['conflicts'] = $conflicts;
      $v['km_since_service'] = (int) $v['current_odometer'] - (int) $v['last_service_km'];
      $v['km_to_service'] = (int) $v['service_interval_km'] - $v['km_since_service'];
      $v['is_available'] = ! $inMaintenance && empty($conflicts);
    }
    unset($v);

    return $vehicles;
  }

  /**
   * Create a rental contract, allocate available internal units, and auto-draft a B2B Partner PO on shortage.
   *
   * @param array<string, mixed> $input
   * @return array{order_id: int, order_number: string, shortage_qty: int, po_number: ?string}
   */
  public function createOrder(array $input, int $actorUserId): array
  {
    $customerId   = (int) ($input['customer_id'] ?? 0);
    $categoryId   = (int) ($input['category_id'] ?? 0);
    $requestedQty = max(1, (int) ($input['requested_qty'] ?? 1));
    $serviceType  = in_array($input['service_type'] ?? '', ['LEPAS_KUNCI', 'DENGAN_SUPIR'], true)
      ? (string) $input['service_type']
      : 'DENGAN_SUPIR';

    $startRaw = str_replace('T', ' ', trim((string) ($input['start_datetime'] ?? '')));
    $endRaw   = str_replace('T', ' ', trim((string) ($input['end_datetime'] ?? '')));
    if (strlen($startRaw) === 16) {
      $startRaw .= ':00';
    }
    if (strlen($endRaw) === 16) {
      $endRaw .= ':00';
    }

    $startTs = strtotime($startRaw);
    $endTs   = strtotime($endRaw);
    if (! $startTs || ! $endTs || $endTs <= $startTs) {
      throw new DomainException(lang('App.sales.err_end_before_start'));
    }

    $category = $this->db->table('vehicle_categories')->where('id', $categoryId)->get()->getRowArray();
    if (! $category) {
      throw new DomainException(lang('App.sales.err_invalid_category'));
    }

    $customer = $this->db->table('customers')->where('id', $customerId)->where('deleted_at', null)->get()->getRowArray();
    if (! $customer) {
      throw new DomainException(lang('App.sales.err_invalid_customer'));
    }

    $durationDays = max(1, (int) ceil(($endTs - $startTs) / 86400));
    $dailyRate = (float) ($input['daily_rate'] ?? 0);
    if ($dailyRate <= 0) {
      $dailyRate = (float) $category['base_daily_rate'] + ($serviceType === 'DENGAN_SUPIR' ? 200000.0 : 0.0);
    }

    $subtotalPerUnit = $dailyRate * $durationDays;
    $totalAmount     = $subtotalPerUnit * $requestedQty;

    $this->db->transBegin();

    try {
      $candidates = $this->getInternalFleetAvailability($startRaw, $endRaw, $categoryId);
      $availableUnits = array_values(array_filter($candidates, static fn(array $v): bool => (bool) $v['is_available']));

      $allocatedInternal = array_slice($availableUnits, 0, $requestedQty);
      $shortageQty       = $requestedQty - count($allocatedInternal);

      $orderNumber = $this->nextDocumentNumber('rental_orders', 'order_number', 'RO');

      $this->db->table('rental_orders')->insert([
        'order_number'   => $orderNumber,
        'customer_id'    => $customerId,
        'user_id'        => $actorUserId,
        'order_date'     => date('Y-m-d'),
        'service_type'   => $serviceType,
        'start_datetime' => date('Y-m-d H:i:s', $startTs),
        'end_datetime'   => date('Y-m-d H:i:s', $endTs),
        'duration_days'  => $durationDays,
        'total_amount'   => $totalAmount,
        'dp_amount'      => 0.00,
        'balance_due'    => $totalAmount,
        'status'         => 'Reserved',
        'notes'          => trim((string) ($input['notes'] ?? '')) ?: null,
        'created_at'     => date('Y-m-d H:i:s'),
        'updated_at'     => date('Y-m-d H:i:s'),
      ]);
      $orderId = (int) $this->db->insertID();

      foreach ($allocatedInternal as $unit) {
        $this->db->table('rental_order_items')->insert([
          'rental_order_id'  => $orderId,
          'vehicle_id'       => (int) $unit['id'],
          'category_id'      => $categoryId,
          'is_partner_fleet' => 0,
          'daily_rate'       => $dailyRate,
          'subtotal'         => $subtotalPerUnit,
          'notes'            => $unit['police_number'] . ' (' . $unit['model'] . ')',
          'created_at'       => date('Y-m-d H:i:s'),
          'updated_at'       => date('Y-m-d H:i:s'),
        ]);
      }

      $poNumber = null;
      if ($shortageQty > 0) {
        for ($i = 0; $i < $shortageQty; $i++) {
          $this->db->table('rental_order_items')->insert([
            'rental_order_id'  => $orderId,
            'vehicle_id'       => null,
            'category_id'      => $categoryId,
            'is_partner_fleet' => 1,
            'daily_rate'       => $dailyRate,
            'subtotal'         => $subtotalPerUnit,
            'notes'            => 'Unit sub-rental mitra (' . $category['category_name'] . ')',
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s'),
          ]);
        }

        $vendorId = (int) ($input['partner_vendor_id'] ?? 0);
        if ($vendorId <= 0) {
          $firstVendor = $this->db->table('partner_vendors')->where('deleted_at', null)->orderBy('id', 'ASC')->get()->getRowArray();
          $vendorId = (int) ($firstVendor['id'] ?? 1);
        }

        // Partner B2B cost rate defaults to ~80% of base daily rate rounded to Rp 10.000.
        $partnerCostRate = max(250000.0, round(((float) $category['base_daily_rate']) * 0.85, -4));
        $totalPartnerCost = $partnerCostRate * $durationDays * $shortageQty;
        $poNumber = $this->nextDocumentNumber('partner_pos', 'po_number', 'PO');

        $this->db->table('partner_pos')->insert([
          'po_number'       => $poNumber,
          'rental_order_id' => $orderId,
          'vendor_id'       => $vendorId,
          'po_date'         => date('Y-m-d'),
          'start_datetime'  => date('Y-m-d H:i:s', $startTs),
          'end_datetime'    => date('Y-m-d H:i:s', $endTs),
          'total_cost'      => $totalPartnerCost,
          'status'          => 'Draft',
          'notes'           => "Kekurangan {$shortageQty} unit {$category['category_name']} untuk kontrak {$orderNumber}",
          'created_at'      => date('Y-m-d H:i:s'),
          'updated_at'      => date('Y-m-d H:i:s'),
        ]);
        $poId = (int) $this->db->insertID();

        $this->db->table('partner_po_items')->insert([
          'partner_po_id'          => $poId,
          'category_id'            => $categoryId,
          'requested_qty'          => $shortageQty,
          'cost_rate'              => $partnerCostRate,
          'subtotal'               => $totalPartnerCost,
          'received_police_number' => null,
          'created_at'             => date('Y-m-d H:i:s'),
          'updated_at'             => date('Y-m-d H:i:s'),
        ]);

        ActivityLogModel::record('CREATE_PARTNER_PO', 'partner_pos', $poId, null, [
          'po_number'       => $poNumber,
          'rental_order_id' => $orderId,
          'shortage_qty'    => $shortageQty,
          'total_cost'      => $totalPartnerCost,
        ], $actorUserId);
      }

      ActivityLogModel::record('CREATE_ORDER', 'rental_orders', $orderId, null, [
        'order_number'  => $orderNumber,
        'status'        => 'Reserved',
        'requested_qty' => $requestedQty,
        'shortage_qty'  => $shortageQty,
        'total_amount'  => $totalAmount,
      ], $actorUserId);

      $this->db->transCommit();

      return [
        'order_id'     => $orderId,
        'order_number' => $orderNumber,
        'shortage_qty' => $shortageQty,
        'po_number'    => $poNumber,
      ];
    } catch (\Throwable $e) {
      $this->db->transRollback();
      throw $e;
    }
  }

  public function approvePartnerPo(int $poId, int $actorUserId): void
  {
    $po = $this->db->table('partner_pos')->where('id', $poId)->get()->getRowArray();
    if (! $po) {
      throw new DomainException(lang('App.procurement.err_po_not_found'));
    }
    if ($po['status'] !== 'Draft') {
      throw new DomainException(lang('App.procurement.err_po_not_draft'));
    }

    $this->db->table('partner_pos')->where('id', $poId)->update([
      'status'     => 'Approved',
      'updated_at' => date('Y-m-d H:i:s'),
    ]);

    ActivityLogModel::record(
      'APPROVE_PARTNER_PO',
      'partner_pos',
      $poId,
      ['status' => 'Draft'],
      ['status' => 'Approved'],
      $actorUserId
    );
  }

  /**
   * Receive physical B2B partner vehicle at Sanur garage, bind it to order items,
   * and record the 1-to-1 Partner Payable liability.
   */
  public function receivePartnerUnit(int $poId, string $policeNumber, string $conditionNotes, int $actorUserId): void
  {
    $po = $this->db->table('partner_pos')->where('id', $poId)->get()->getRowArray();
    if (! $po) {
      throw new DomainException(lang('App.procurement.err_po_not_found'));
    }
    if (! in_array($po['status'], ['Draft', 'Approved'], true)) {
      throw new DomainException(lang('App.procurement.err_po_already_rec'));
    }

    $plate = strtoupper(trim($policeNumber));
    if ($plate === '') {
      throw new DomainException(lang('App.procurement.err_plate_required'));
    }

    $poItems = $this->db->table('partner_po_items')->where('partner_po_id', $poId)->get()->getResultArray();
    $firstItem = $poItems[0] ?? null;
    $categoryId = (int) ($firstItem['category_id'] ?? 1);
    $category = $this->db->table('vehicle_categories')->where('id', $categoryId)->get()->getRowArray();

    $this->db->transBegin();

    try {
      $existingVehicle = $this->db->table('vehicles')->where('police_number', $plate)->get()->getRowArray();
      if ($existingVehicle) {
        $partnerVehicleId = (int) $existingVehicle['id'];
      } else {
        $this->db->table('vehicles')->insert([
          'category_id'         => $categoryId,
          'police_number'       => $plate,
          'brand'               => 'Mitra',
          'model'               => ($category['category_name'] ?? 'Unit') . ' Rekanan',
          'year'                => (int) date('Y'),
          'transmission'        => 'AUTOMATIC',
          'fuel_type'           => 'BENSIN',
          'ownership_status'    => 'PARTNER',
          'current_odometer'    => 10000,
          'last_service_km'     => 10000,
          'service_interval_km' => 5000,
          'status'              => 'AVAILABLE',
          'created_at'          => date('Y-m-d H:i:s'),
          'updated_at'          => date('Y-m-d H:i:s'),
        ]);
        $partnerVehicleId = (int) $this->db->insertID();
      }

      $this->db->table('partner_po_items')
        ->where('partner_po_id', $poId)
        ->update([
          'received_police_number' => $plate,
          'updated_at'             => date('Y-m-d H:i:s'),
        ]);

      $unassignedItem = $this->db->table('rental_order_items')
        ->where('rental_order_id', (int) $po['rental_order_id'])
        ->where('is_partner_fleet', 1)
        ->where('vehicle_id', null)
        ->orderBy('id', 'ASC')
        ->get()
        ->getRowArray();

      if ($unassignedItem) {
        $this->db->table('rental_order_items')
          ->where('id', (int) $unassignedItem['id'])
          ->update([
            'vehicle_id' => $partnerVehicleId,
            'notes'      => 'Unit mitra ' . $plate . ($conditionNotes !== '' ? ' - ' . $conditionNotes : ''),
            'updated_at' => date('Y-m-d H:i:s'),
          ]);
      }

      $oldStatus = $po['status'];
      $this->db->table('partner_pos')->where('id', $poId)->update([
        'status'     => 'UnitReceived',
        'notes'      => trim(($po['notes'] ?? '') . ($conditionNotes !== '' ? ' | Fisik: ' . $conditionNotes : '')),
        'updated_at' => date('Y-m-d H:i:s'),
      ]);

      $existingPayable = $this->db->table('partner_payables')->where('partner_po_id', $poId)->get()->getRowArray();
      if (! $existingPayable) {
        $this->db->table('partner_payables')->insert([
          'partner_po_id'     => $poId,
          'vendor_id'         => (int) $po['vendor_id'],
          'amount_payable'    => (float) $po['total_cost'],
          'amount_paid'       => 0.00,
          'balance_due'       => (float) $po['total_cost'],
          'payment_proof_url' => null,
          'status'            => 'Recorded',
          'settlement_date'   => null,
          'created_at'        => date('Y-m-d H:i:s'),
          'updated_at'        => date('Y-m-d H:i:s'),
        ]);

        $vendor = $this->db->table('partner_vendors')->where('id', (int) $po['vendor_id'])->get()->getRowArray();
        (new AccountingService($this->db))->recordPartnerVendorBill(
          $poId,
          (string) $po['po_number'],
          (string) ($vendor['vendor_name'] ?? 'Partner Vendor'),
          (float) $po['total_cost'],
          $actorUserId
        );
      }

      ActivityLogModel::record(
        'RECEIVE_PARTNER_UNIT',
        'partner_pos',
        $poId,
        ['status' => $oldStatus],
        ['status' => 'UnitReceived', 'received_police_number' => $plate],
        $actorUserId
      );

      $this->db->transCommit();
    } catch (\Throwable $e) {
      $this->db->transRollback();
      throw $e;
    }
  }

  public function nextDocumentNumber(string $table, string $column, string $prefix): string
  {
    $ym = date('Ym');
    $pattern = "{$prefix}-{$ym}-%";
    $last = $this->db->table($table)
      ->select($column)
      ->like($column, "{$prefix}-{$ym}-", 'after')
      ->orderBy('id', 'DESC')
      ->limit(1)
      ->get()
      ->getRowArray();

    $seq = 1;
    if ($last && preg_match('/-(\d{4})$/', (string) $last[$column], $m)) {
      $seq = ((int) $m[1]) + 1;
    } else {
      $seq = $this->db->table($table)->countAllResults() + 1;
    }

    return sprintf('%s-%s-%04d', $prefix, $ym, $seq);
  }
}
