<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $order
 * @var list<array<string, mixed>> $items
 * @var list<array<string, mixed>> $dispatches
 * @var array<string, mixed>|null $invoice
 * @var array<string, mixed>|null $po
 * @var array<string, mixed>|null $payable
 * @var array<string, mixed>|null $activeSpk
 * @var array<string, mixed>|null $activeSpkDepChecklist
 * @var list<array<string, mixed>> $dispatchVehicles
 * @var list<array<string, mixed>> $availableDrivers
 */
?>

<?= $this->section('content') ?>

<?php
$orderId       = (int) $order['id'];
$returnTo      = 'sales/orders/show/' . $orderId;
$status        = (string) $order['status'];
$states        = ['Draft', 'Reserved', 'Confirmed', 'InTrip', 'Returned', 'Closed'];
$currentIdx    = array_search($status, $states, true);
if ($currentIdx === false) {
  $currentIdx = -1;
}

$totalAmt      = (float) $order['total_amount'];
$dpAmt         = (float) $order['dp_amount'];
$minDp         = round($totalAmt * 0.5, 2);
$isPaidUpfront = $dpAmt >= $totalAmt && $totalAmt > 0;
$isChauffeured = ($order['service_type'] === 'DENGAN_SUPIR');

$canCancel = in_array($status, ['Draft', 'Reserved', 'Confirmed'], true)
  && empty($dispatches)
  && empty($invoice)
  && (empty($po) || $po['status'] !== 'UnitReceived')
  && can('sales.cancel');

$needsDispatch = in_array($status, ['Confirmed', 'InTrip'], true)
  && count($dispatches) < count($items)
  && can('fleet.dispatch')
  && ! empty($dispatchVehicles);

$firstVehOdo   = ! empty($dispatchVehicles) ? (int) $dispatchVehicles[0]['current_odometer'] : 20000;
$defaultOpCash = $isChauffeured ? (int) (max(1, (int) ceil(((int) $order['duration_hours']) / 12)) * 150000) : 0;
$depKm         = (int) ($activeSpkDepChecklist['odometer_reading'] ?? 20000);

$statusBadgeClass = match ($status) {
  'Confirmed', 'Closed' => 'pb-badge-success',
  'InTrip', 'Returned'  => 'pb-badge-promo',
  'Cancelled'           => 'pb-badge-error',
  default               => 'pb-badge-warning',
};
?>

<div class="pb-page-head">
  <div>
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
      <h1 class="pb-mono text-2xl"><?= esc($order['order_number']) ?></h1>
      <span class="pb-badge <?= $statusBadgeClass ?>"><?= esc(status_label($status)) ?></span>
      <span class="pb-badge"><?= esc(status_label((string) $order['service_type'])) ?></span>
    </div>
    <p class="pb-page-subtitle">
      <?= esc(t('sales.recorded_at_by', [date('d/m/Y H:i', strtotime((string) $order['created_at'])), $order['creator_name']])) ?>
    </p>
  </div>

  <div class="pb-page-actions">
    <a href="<?= base_url('sales/orders') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
    <a href="<?= base_url('sales/orders/print/' . $orderId) ?>" target="_blank" rel="noopener" class="pb-btn pb-btn-secondary"><?= esc(t('sales.print_agreement')) ?></a>
    <?php if (! empty($invoice)): ?>
      <a href="<?= base_url('finance/invoices/print/' . (int) $invoice['id']) ?>" target="_blank" rel="noopener" class="pb-btn pb-btn-secondary"><?= esc(t('common.print') . ' ' . $invoice['invoice_number']) ?></a>
    <?php endif; ?>
    <?php if ($canCancel): ?>
      <button type="button" class="pb-btn pb-btn-secondary" style="color: var(--pb-error); border-color: var(--pb-error-border);" data-dialog-open="dialog-cancel-order"><?= esc(t('sales.cancel_contract_btn')) ?></button>
    <?php endif; ?>
  </div>
</div>

<?php if ($status === 'Cancelled'): ?>
  <div class="pb-alert pb-alert-error" role="status">
    <div>
      <strong><?= esc(t('sales.cancelled_banner_title')) ?>:</strong>
      <?= esc((string) ($order['cancel_reason'] ?? '-')) ?>
      <?php if (! empty($order['cancelled_at'])): ?>
        <span class="pb-mono text-xs">(<?= date('d/m/Y H:i', strtotime((string) $order['cancelled_at'])) ?>)</span>
      <?php endif; ?>
    </div>
  </div>
<?php else: ?>
  <div class="pb-card" style="margin-bottom: 1.25rem;" aria-label="<?= esc(t('sales.lifecycle_aria')) ?>">
    <ol class="pb-stepper">
      <?php foreach ($states as $idx => $st): ?>
        <?php
        $cls = '';
        if ($currentIdx !== -1 && $idx < $currentIdx) {
          $cls = 'is-done';
        } elseif ($idx === $currentIdx) {
          $cls = 'is-current';
        }
        ?>
        <li class="pb-step <?= $cls ?>"><?= ($idx + 1) . '. ' . esc(status_label($st)) ?></li>
      <?php endforeach; ?>
    </ol>
  </div>
<?php endif; ?>

<div class="pb-split">
  <div class="pb-stack">

    <?php if (in_array($status, ['Draft', 'Reserved'], true)): ?>
      <section class="pb-card pb-card-elevated pb-action-hub" aria-labelledby="verify-hub-title">
        <div class="pb-card-head">
          <div>
            <h2 id="verify-hub-title"><?= esc(t('finance.verify_payment_title')) ?></h2>
            <p class="pb-muted text-xs"><?= esc(t('sales.step_verify_help')) ?></p>
          </div>
        </div>
        <?php if (can('finance.verify_dp')): ?>
          <form action="<?= base_url('finance/dp/verify/' . $orderId) ?>" method="post" class="pb-form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="return_to" value="<?= esc($returnTo) ?>">
            <div class="pb-form-grid pb-form-grid-2">
              <div class="pb-field">
                <label for="od-pay-mode" class="pb-label"><?= esc(t('finance.payment_option_label')) ?></label>
                <select id="od-pay-mode" name="payment_mode" class="pb-select" data-min-dp="<?= (int) round($minDp) ?>" data-full-amt="<?= (int) round($totalAmt) ?>">
                  <option value="DP_50"><?= esc(t('finance.opt_dp_50', [number_format($minDp, 0, ',', '.')])) ?></option>
                  <option value="FULL_100"><?= esc(t('finance.opt_full_100', [number_format($totalAmt, 0, ',', '.')])) ?></option>
                  <option value="CUSTOM"><?= esc(t('finance.opt_custom_dp')) ?></option>
                </select>
              </div>
              <div class="pb-field">
                <label for="od-pay-ref" class="pb-label"><?= esc(t('finance.transfer_ref_label')) ?></label>
                <input type="text" id="od-pay-ref" name="payment_reference" class="pb-input pb-mono" maxlength="60" placeholder="<?= esc(t('finance.transfer_ref_ph')) ?>" required>
              </div>
            </div>

            <div class="pb-field" id="od-custom-dp-wrap" style="display: none;">
              <label for="od-dp-amount" class="pb-label"><?= esc(t('finance.custom_dp_label')) ?></label>
              <input type="text" id="od-dp-amount" name="dp_amount" class="pb-input" data-currency value="<?= (int) round($minDp) ?>">
            </div>

            <?php if (can('finance.invoice')): ?>
              <label id="od-auto-inv-wrap" style="display: none; align-items: center; gap: 8px; cursor: pointer;" class="text-sm pb-strong">
                <input type="checkbox" name="auto_invoice" value="1" checked style="width: 16px; height: 16px;">
                <span><?= esc(t('finance.auto_invoice_check')) ?></span>
              </label>
            <?php endif; ?>

            <div style="display: flex; justify-content: flex-end;">
              <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('finance.validate_dp_btn')) ?></button>
            </div>
          </form>
        <?php else: ?>
          <p class="pb-muted text-sm"><?= esc(t('common.waiting_cashier')) ?> · <?= esc(t('sales.min_dp_label')) ?>: <strong class="pb-price">Rp <?= number_format($minDp, 0, ',', '.') ?></strong></p>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($needsDispatch): ?>
      <section class="pb-card pb-card-elevated pb-action-hub" aria-labelledby="spk-hub-title">
        <div class="pb-card-head">
          <div>
            <h2 id="spk-hub-title"><?= esc(t('fleet.create_spk_title')) ?></h2>
            <p class="pb-muted text-xs"><?= esc(t('fleet.kasbon_journal_help')) ?></p>
          </div>
        </div>
        <form action="<?= base_url('fleet/dispatches/store') ?>" method="post" class="pb-form-grid">
          <?= csrf_field() ?>
          <input type="hidden" name="rental_order_id" value="<?= $orderId ?>">
          <input type="hidden" name="return_to" value="<?= esc($returnTo) ?>">

          <div class="pb-form-grid pb-form-grid-2">
            <div class="pb-field">
              <label for="od-vehicle-id" class="pb-label"><?= esc(t('fleet.unit_dispatched_label')) ?></label>
              <select id="od-vehicle-id" name="vehicle_id" class="pb-select" required>
                <?php foreach ($dispatchVehicles as $dv): ?>
                  <option value="<?= (int) $dv['id'] ?>" data-odo="<?= (int) $dv['current_odometer'] ?>"><?= esc($dv['label']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="pb-field">
              <label for="od-driver-id" class="pb-label"><?= esc(t('fleet.official_driver_label')) ?></label>
              <select id="od-driver-id" name="driver_id" class="pb-select" <?= $isChauffeured ? 'required' : '' ?>>
                <?php if (! $isChauffeured): ?>
                  <option value=""><?= esc(t('fleet.self_drive_no_driver')) ?></option>
                <?php else: ?>
                  <option value=""><?= esc(t('fleet.select_driver_ph')) ?></option>
                <?php endif; ?>
                <?php foreach ($availableDrivers as $drv): ?>
                  <option value="<?= (int) $drv['id'] ?>">
                    <?= esc($drv['full_name']) ?> · <?= esc(status_label((string) ($drv['driver_type'] ?? 'PERMANENT'))) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="pb-form-grid pb-form-grid-3">
            <div class="pb-field">
              <label for="od-dep-odo" class="pb-label"><?= esc(t('fleet.dep_odo_label')) ?></label>
              <input type="text" id="od-dep-odo" name="departure_odometer" class="pb-input pb-mono" data-num value="<?= number_format($firstVehOdo, 0, ',', '.') ?>" required>
            </div>

            <div class="pb-field">
              <label for="od-fuel-lvl" class="pb-label"><?= esc(t('fleet.init_fuel_label')) ?></label>
              <select id="od-fuel-lvl" name="fuel_level" class="pb-select" required>
                <option value="F" selected><?= esc(t('fleet.fuel_full')) ?></option>
                <option value="3/4"><?= esc(t('fleet.fuel_34')) ?></option>
                <option value="1/2"><?= esc(t('fleet.fuel_12')) ?></option>
                <option value="1/4"><?= esc(t('fleet.fuel_14')) ?></option>
                <option value="E"><?= esc(t('fleet.fuel_empty')) ?></option>
              </select>
            </div>

            <div class="pb-field">
              <label for="od-op-allowance" class="pb-label"><?= esc(t('fleet.op_allowance_label')) ?></label>
              <input type="text" id="od-op-allowance" name="operational_allowance" class="pb-input pb-mono" data-currency value="<?= number_format($defaultOpCash, 0, ',', '.') ?>" required>
            </div>
          </div>

          <div class="pb-field">
            <label for="od-spk-notes" class="pb-label"><?= esc(t('fleet.dep_notes_label')) ?></label>
            <input type="text" id="od-spk-notes" name="notes" class="pb-input" maxlength="500" placeholder="<?= esc(t('fleet.dep_notes_ph')) ?>">
          </div>

          <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="pb-btn pb-btn-primary" data-loading-text="<?= esc(t('fleet.issuing_spk')) ?>"><?= esc(t('fleet.issue_spk_btn')) ?></button>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <?php if (! empty($activeSpk) && can('fleet.return')): ?>
      <section class="pb-card pb-card-elevated pb-action-hub" aria-labelledby="ret-hub-title">
        <div class="pb-card-head">
          <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
            <h2 id="ret-hub-title"><?= esc(t('fleet.return_title')) ?></h2>
            <span class="pb-mono text-xs"><?= esc($activeSpk['dispatch_number']) ?></span>
            <span class="pb-plate"><?= esc($activeSpk['police_number']) ?></span>
          </div>
        </div>
        <form action="<?= base_url('fleet/checklists/store') ?>" method="post" class="pb-form-grid">
          <?= csrf_field() ?>
          <input type="hidden" name="trip_dispatch_id" value="<?= (int) $activeSpk['id'] ?>">
          <input type="hidden" name="return_to" value="<?= esc($returnTo) ?>">

          <div class="pb-form-grid pb-form-grid-2">
            <div class="pb-field">
              <label for="od-ret-odo" class="pb-label"><?= esc(t('fleet.ret_odo_label')) ?> (<?= esc(t('fleet.col_start_km')) ?>: <?= number_format($depKm, 0, ',', '.') ?> KM)</label>
              <input type="text" id="od-ret-odo" name="return_odometer" class="pb-input pb-mono" data-num value="<?= number_format($depKm + 120, 0, ',', '.') ?>" required>
            </div>
            <div class="pb-field">
              <label for="od-ret-fuel" class="pb-label"><?= esc(t('fleet.ret_fuel_label')) ?></label>
              <select id="od-ret-fuel" name="fuel_level" class="pb-select" required>
                <option value="F" selected><?= esc(t('fleet.fuel_full')) ?></option>
                <option value="3/4"><?= esc(t('fleet.fuel_34')) ?></option>
                <option value="1/2"><?= esc(t('fleet.fuel_12')) ?></option>
                <option value="1/4"><?= esc(t('fleet.fuel_14')) ?></option>
                <option value="E"><?= esc(t('fleet.fuel_empty')) ?></option>
              </select>
            </div>
          </div>

          <div class="pb-form-grid pb-form-grid-2">
            <div class="pb-field">
              <label for="od-ret-notes" class="pb-label"><?= esc(t('fleet.ret_keys_label')) ?></label>
              <input type="text" id="od-ret-notes" name="return_notes" class="pb-input" maxlength="255" value="<?= esc(t('fleet.ret_keys_ph')) ?>">
            </div>
            <div class="pb-field">
              <label for="od-body-cond" class="pb-label"><?= esc(t('fleet.body_cond_label')) ?></label>
              <input type="text" id="od-body-cond" name="body_condition" class="pb-input" maxlength="500" value="<?= esc(t('fleet.body_cond_default')) ?>">
            </div>
          </div>

          <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="pb-btn pb-btn-primary" data-loading-text="<?= esc(t('fleet.saving_return')) ?>"><?= esc(t('fleet.save_return_btn')) ?></button>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <?php if (in_array($status, ['Confirmed', 'InTrip', 'Returned'], true) && empty($invoice) && can('finance.invoice')): ?>
      <?php if ($status === 'Returned' || $isPaidUpfront): ?>
        <section class="pb-card pb-card-elevated <?= $status === 'Returned' ? 'pb-action-hub' : '' ?>" aria-labelledby="inv-hub-title">
          <div class="pb-card-head">
            <h2 id="inv-hub-title"><?= esc(t('finance.create_inv_title')) ?></h2>
          </div>
          <?php if ($isPaidUpfront): ?>
            <div class="pb-alert pb-alert-success" style="margin-bottom: 0.875rem;">
              <span><?= esc(t('finance.paid_upfront_notice')) ?></span>
            </div>
          <?php endif; ?>
          <form action="<?= base_url('finance/invoices/store') ?>" method="post" class="pb-form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="rental_order_id" value="<?= $orderId ?>">
            <input type="hidden" name="return_to" value="<?= esc($returnTo) ?>">
            <div class="pb-form-grid pb-form-grid-3">
              <div class="pb-field">
                <label for="od-extra" class="pb-label"><?= esc(t('finance.extra_charges_label')) ?></label>
                <input type="text" id="od-extra" name="extra_charges" class="pb-input pb-mono" data-currency value="0">
              </div>
              <div class="pb-field">
                <label for="od-discount" class="pb-label"><?= esc(t('finance.discount_label')) ?></label>
                <input type="text" id="od-discount" name="discount" class="pb-input pb-mono" data-currency value="0">
              </div>
              <div class="pb-field">
                <label for="od-due-date" class="pb-label"><?= esc(t('finance.due_date_label')) ?></label>
                <input type="text" id="od-due-date" name="due_date" class="pb-input" data-datepicker value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required>
              </div>
            </div>
            <div class="pb-field">
              <label for="od-extra-desc" class="pb-label"><?= esc(t('finance.extra_desc_label')) ?></label>
              <input type="text" id="od-extra-desc" name="extra_description" class="pb-input" maxlength="255" placeholder="<?= esc(t('finance.extra_desc_ph')) ?>">
            </div>
            <div style="display: flex; justify-content: flex-end;">
              <button type="submit" class="pb-btn pb-btn-primary" data-loading-text="<?= esc(t('finance.posting_inv')) ?>"><?= esc(t('finance.post_inv_btn')) ?></button>
            </div>
          </form>
        </section>
      <?php endif; ?>
    <?php endif; ?>

    <section class="pb-card pb-card-elevated" aria-labelledby="unit-alloc-title">
      <div class="pb-card-head">
        <h2 id="unit-alloc-title"><?= esc(t('sales.alloc_title')) ?></h2>
      </div>
      <div class="pb-table-wrap">
        <table class="pb-table">
          <thead>
            <tr>
              <th><?= esc(t('sales.category_label')) ?></th>
              <th><?= esc(t('sales.col_source')) ?></th>
              <th><?= esc(t('sales.col_plate')) ?></th>
              <th><?= esc(t('sales.rate_per_hour_label')) ?></th>
              <th><?= esc(t('common.subtotal')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td>
                  <div class="pb-strong"><?= esc($it['category_name']) ?></div>
                  <?php if (! empty($it['notes'])): ?>
                    <div class="pb-muted text-xs"><?= esc($it['notes']) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ((int) $it['is_partner_fleet'] === 1): ?>
                    <span class="pb-badge pb-badge-warning"><?= esc(status_label('PARTNER')) ?></span>
                  <?php else: ?>
                    <span class="pb-badge pb-badge-success"><?= esc(status_label('INTERNAL')) ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (! empty($it['police_number'])): ?>
                    <span class="pb-plate"><?= esc($it['police_number']) ?></span>
                  <?php else: ?>
                    <span class="pb-muted text-xs"><?= esc(t('sales.waiting_partner_unit')) ?></span>
                  <?php endif; ?>
                </td>
                <td class="pb-price">Rp <?= number_format((float) $it['hourly_rate'], 0, ',', '.') ?></td>
                <td class="pb-price">Rp <?= number_format((float) $it['subtotal'], 0, ',', '.') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <?php if (! empty($po)): ?>
      <section class="pb-card" aria-labelledby="linked-po-title">
        <div class="pb-card-head">
          <h2 id="linked-po-title"><?= esc(t('sales.linked_po_title')) ?></h2>
          <span class="pb-badge <?= $po['status'] === 'Cancelled' ? 'pb-badge-error' : ($po['status'] === 'UnitReceived' ? 'pb-badge-success' : 'pb-badge-warning') ?>"><?= esc(status_label((string) $po['status'])) ?></span>
        </div>
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
          <div>
            <div class="pb-mono pb-strong"><?= esc($po['po_number']) ?> · <?= esc($po['vendor_name']) ?></div>
            <div class="pb-muted text-xs"><?= esc(t('sales.partner_principal')) ?> <strong class="pb-price">Rp <?= number_format((float) $po['total_cost'], 0, ',', '.') ?></strong></div>
          </div>
          <div style="display: flex; flex-wrap: wrap; gap: 6px;">
            <?php if ($po['status'] === 'Draft' && $status !== 'Cancelled' && can('procurement.approve')): ?>
              <form action="<?= base_url('procurement/orders/approve/' . (int) $po['id']) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="<?= esc($returnTo) ?>">
                <button type="submit" class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('procurement.approve_btn')) ?></button>
              </form>
            <?php endif; ?>
            <?php if (! empty($payable) && $payable['status'] === 'Recorded' && can('finance.settle_payable')): ?>
              <form action="<?= base_url('finance/payables/settle/' . (int) $payable['id']) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="<?= esc($returnTo) ?>">
                <button type="submit" class="pb-btn pb-btn-success pb-btn-sm"><?= esc(t('finance.settle_partner_btn')) ?></button>
              </form>
            <?php endif; ?>
            <?php if (can('procurement.view')): ?>
              <a href="<?= base_url('procurement/orders/show/' . (int) $po['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('sales.open_po')) ?></a>
            <?php endif; ?>
          </div>
        </div>

        <?php if (in_array($po['status'], ['Draft', 'Approved'], true) && $status !== 'Cancelled' && can('procurement.receive')): ?>
          <form action="<?= base_url('procurement/orders/receive/' . (int) $po['id']) ?>" method="post" class="pb-form-grid" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--pb-border);">
            <?= csrf_field() ?>
            <input type="hidden" name="return_to" value="<?= esc($returnTo) ?>">
            <div class="pb-form-grid pb-form-grid-2">
              <div class="pb-field">
                <label for="od-partner-plate" class="pb-label"><?= esc(t('procurement.partner_plate_label')) ?></label>
                <input type="text" id="od-partner-plate" name="police_number" class="pb-input pb-mono" placeholder="DK 1928 XX" maxlength="15" required>
              </div>
              <div class="pb-field">
                <label for="od-partner-cond" class="pb-label"><?= esc(t('procurement.cond_notes_label')) ?></label>
                <input type="text" id="od-partner-cond" name="physical_condition_notes" class="pb-input" maxlength="255" placeholder="<?= esc(t('procurement.cond_notes_ph')) ?>">
              </div>
            </div>
            <div style="display: flex; justify-content: flex-end;">
              <button type="submit" class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('procurement.confirm_receive_btn')) ?></button>
            </div>
          </form>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if (! empty($dispatches)): ?>
      <section class="pb-card" aria-labelledby="linked-spk-title">
        <div class="pb-card-head">
          <h2 id="linked-spk-title"><?= esc(t('sales.linked_spk_title')) ?></h2>
        </div>
        <div class="pb-table-wrap">
          <table class="pb-table">
            <thead>
              <tr>
                <th><?= esc(t('sales.col_spk_no')) ?></th>
                <th><?= esc(t('sales.col_plate')) ?></th>
                <th><?= esc(t('sales.col_driver')) ?></th>
                <th><?= esc(t('sales.col_cash_advance')) ?></th>
                <th><?= esc(t('common.status')) ?></th>
                <th><?= esc(t('common.detail')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($dispatches as $sp): ?>
                <tr>
                  <td class="pb-mono"><?= esc($sp['dispatch_number']) ?></td>
                  <td><span class="pb-plate"><?= esc($sp['police_number']) ?></span></td>
                  <td>
                    <div><?= esc($sp['driver_name'] ?? status_label('LEPAS_KUNCI')) ?></div>
                    <?php if (! empty($sp['driver_type'])): ?>
                      <div class="pb-muted text-xs"><?= esc(status_label((string) $sp['driver_type'])) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="pb-price">Rp <?= number_format((float) $sp['operational_allowance'], 0, ',', '.') ?></td>
                  <td><span class="pb-badge <?= $sp['status'] === 'Completed' ? 'pb-badge-success' : 'pb-badge-promo' ?>"><?= esc(status_label((string) $sp['status'])) ?></span></td>
                  <td>
                    <?php if (can('fleet.view')): ?>
                      <a href="<?= base_url('fleet/dispatches/show/' . (int) $sp['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('sales.open_spk')) ?></a>
                    <?php else: ?>
                      <span class="pb-muted text-xs"><?= esc(t('common.garage_only')) ?></span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>
  </div>

  <div class="pb-stack">
    <section class="pb-card pb-card-surface" aria-labelledby="fin-box-title">
      <div class="pb-card-head">
        <h2 id="fin-box-title"><?= esc(t('sales.billing_box_title')) ?></h2>
        <?php if ($isPaidUpfront): ?>
          <span class="pb-badge pb-badge-success"><?= esc(t('common.paid_full')) ?> 100%</span>
        <?php endif; ?>
      </div>
      <div class="pb-kv-list">
        <div class="pb-kv-row">
          <span class="pb-muted"><?= esc(t('sales.total_contract_label')) ?></span>
          <span class="pb-price">Rp <?= number_format($totalAmt, 0, ',', '.') ?></span>
        </div>
        <div class="pb-kv-row">
          <span class="pb-muted"><?= esc(t('sales.verified_dp')) ?></span>
          <span class="pb-price pb-text-success">Rp <?= number_format($dpAmt, 0, ',', '.') ?></span>
        </div>
        <div class="pb-kv-row">
          <span class="pb-strong"><?= esc(t('sales.remaining_settlement')) ?></span>
          <span class="pb-price text-lg <?= (float) $order['balance_due'] > 0 ? 'pb-text-error' : 'pb-text-success' ?>">
            Rp <?= number_format((float) $order['balance_due'], 0, ',', '.') ?>
          </span>
        </div>
      </div>

      <?php if (! empty($invoice)): ?>
        <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--pb-border); display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px;">
          <span class="pb-mono text-xs"><?= esc($invoice['invoice_number']) ?> (<?= esc(status_label((string) $invoice['status'])) ?>)</span>
          <div style="display: flex; flex-wrap: wrap; gap: 6px;">
            <?php if ($invoice['status'] !== 'Paid' && can('finance.pay_invoice')): ?>
              <form action="<?= base_url('finance/invoices/pay/' . (int) $invoice['id']) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="<?= esc($returnTo) ?>">
                <button type="submit" class="pb-btn pb-btn-success pb-btn-sm" data-loading-text="<?= esc(t('finance.processing_pay')) ?>"><?= esc(t('finance.confirm_pay_btn')) ?></button>
              </form>
            <?php endif; ?>
            <?php if (can('finance.view')): ?>
              <a href="<?= base_url('finance/invoices/show/' . (int) $invoice['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('sales.view_invoice')) ?></a>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </section>

    <section class="pb-card" aria-labelledby="cust-box-title">
      <div class="pb-card-head">
        <h2 id="cust-box-title"><?= esc(t('sales.renter_schedule_title')) ?></h2>
      </div>
      <div class="pb-kv-list">
        <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('sales.col_customer')) ?></span><strong><?= esc($order['customer_name']) ?></strong></div>
        <div class="pb-kv-row"><span class="pb-muted">WhatsApp</span><span><?= esc($order['customer_phone']) ?></span></div>
        <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('sales.identity_label')) ?></span><span class="pb-mono"><?= esc($order['identity_number']) ?></span></div>
        <?php if (! empty($order['customer_address'])): ?>
          <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('common.address')) ?></span><span><?= esc($order['customer_address']) ?></span></div>
        <?php endif; ?>
        <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('sales.start_label')) ?></span><span><?= date('d/m/Y H:i', strtotime((string) $order['start_datetime'])) ?> WITA</span></div>
        <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('sales.end_label')) ?></span><span><?= date('d/m/Y H:i', strtotime((string) $order['end_datetime'])) ?> WITA (<?= (int) $order['duration_hours'] ?> <?= esc(t('common.hours')) ?>)</span></div>
      </div>
      <?php if (! empty($order['notes'])): ?>
        <p class="pb-muted text-xs" style="margin-top: 12px; background: var(--pb-surface); padding: 8px 10px; border-radius: 8px;">
          <?= esc($order['notes']) ?>
        </p>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php if ($canCancel): ?>
  <dialog id="dialog-cancel-order" class="pb-dialog" aria-labelledby="dlg-cancel-title">
    <form action="<?= base_url('sales/orders/cancel/' . $orderId) ?>" method="post">
      <?= csrf_field() ?>
      <div class="pb-dialog-head">
        <h2 id="dlg-cancel-title"><?= esc(t('sales.cancel_dialog_title')) ?></h2>
        <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
      </div>
      <div class="pb-dialog-body pb-form-grid">
        <div class="pb-field">
          <label for="cancel_reason" class="pb-label"><?= esc(t('sales.cancel_reason_label')) ?></label>
          <textarea id="cancel_reason" name="cancel_reason" class="pb-textarea" maxlength="255" placeholder="<?= esc(t('sales.cancel_reason_ph')) ?>" required></textarea>
        </div>
        <?php if ($dpAmt > 0): ?>
          <div class="pb-field">
            <label for="dp_disposition" class="pb-label"><?= esc(t('sales.dp_disposition_label')) ?> (Rp <?= number_format($dpAmt, 0, ',', '.') ?>)</label>
            <select id="dp_disposition" name="dp_disposition" class="pb-select">
              <option value="REFUND"><?= esc(t('sales.dp_disp_refund')) ?></option>
              <option value="FORFEIT"><?= esc(t('sales.dp_disp_forfeit')) ?></option>
            </select>
          </div>
        <?php endif; ?>
      </div>
      <div class="pb-dialog-foot">
        <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.back')) ?></button>
        <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('sales.confirm_cancel_btn')) ?></button>
      </div>
    </form>
  </dialog>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script nonce="<?= esc(csp_nonce()) ?>">
  document.addEventListener('DOMContentLoaded', function() {
    var payMode = document.getElementById('od-pay-mode');
    var customWrap = document.getElementById('od-custom-dp-wrap');
    var customInput = document.getElementById('od-dp-amount');
    var autoInvWrap = document.getElementById('od-auto-inv-wrap');

    if (payMode) {
      function syncPayMode() {
        var mode = payMode.value;
        if (customWrap) {
          customWrap.style.display = mode === 'CUSTOM' ? 'flex' : 'none';
        }
        if (autoInvWrap) {
          autoInvWrap.style.display = mode === 'FULL_100' ? 'inline-flex' : 'none';
        }
        if (customInput && window.pbFormatInt) {
          if (mode === 'DP_50') {
            customInput.value = window.pbFormatInt(parseFloat(payMode.getAttribute('data-min-dp') || '0'));
          } else if (mode === 'FULL_100') {
            customInput.value = window.pbFormatInt(parseFloat(payMode.getAttribute('data-full-amt') || '0'));
          }
        }
      }
      payMode.addEventListener('change', syncPayMode);
      syncPayMode();
    }

    var vehSelect = document.getElementById('od-vehicle-id');
    var depOdo = document.getElementById('od-dep-odo');
    if (vehSelect && depOdo) {
      vehSelect.addEventListener('change', function() {
        var opt = vehSelect.options[vehSelect.selectedIndex];
        var odo = opt ? opt.getAttribute('data-odo') : '';
        if (odo && window.pbFormatInt) {
          depOdo.value = window.pbFormatInt(parseInt(odo, 10) || 0);
        }
      });
    }
  });
</script>
<?= $this->endSection() ?>