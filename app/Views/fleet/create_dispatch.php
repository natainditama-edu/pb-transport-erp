<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$vehicleOptions = [];
foreach ($items as $it) {
    if (! empty($it['vehicle_id'])) {
        $vehicleOptions[(int) $it['vehicle_id']] = [
            'id'               => (int) $it['vehicle_id'],
            'police_number'    => $it['police_number'],
            'label'            => $it['police_number'] . ' · ' . $it['brand'] . ' ' . $it['model'],
            'current_odometer' => (int) $it['current_odometer'],
        ];
    }
}
if (empty($vehicleOptions)) {
    foreach ($fallbackVehicles as $fv) {
        $vehicleOptions[(int) $fv['id']] = [
            'id'               => (int) $fv['id'],
            'police_number'    => $fv['police_number'],
            'label'            => $fv['police_number'] . ' · ' . $fv['brand'] . ' ' . $fv['model'],
            'current_odometer' => (int) $fv['current_odometer'],
        ];
    }
}
$firstVehicle = reset($vehicleOptions) ?: ['current_odometer' => 0];
$initFuelCash = $order['service_type'] === 'LEPAS_KUNCI' ? 0 : 300000;
$initTollCash = $order['service_type'] === 'LEPAS_KUNCI' ? 0 : 150000;
?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('fleet.create_spk_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('procurement.ref_contract')) ?> <strong class="pb-mono"><?= esc($order['order_number']) ?></strong> · <?= esc(t('sales.renter_heading')) ?>: <?= esc($order['customer_name']) ?></p>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('sales/orders/show/' . $order['id']) ?>" class="pb-btn pb-btn-secondary"><?= esc(t('fleet.back_to_contract')) ?></a>
  </div>
</div>

<div class="pb-split">
  <section class="pb-card pb-card-elevated" aria-labelledby="spk-form-title">
    <div class="pb-card-head"><h2 id="spk-form-title"><?= esc(t('fleet.assignment_section')) ?></h2></div>

    <form action="<?= base_url('fleet/dispatches/store') ?>" method="post" class="pb-form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="rental_order_id" value="<?= (int) $order['id'] ?>">

      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="vehicle_id" class="pb-label"><?= esc(t('fleet.unit_dispatched_label')) ?></label>
          <select id="vehicle_id" name="vehicle_id" class="pb-select" required>
            <?php foreach ($vehicleOptions as $vo): ?>
              <option value="<?= (int) $vo['id'] ?>" data-km="<?= (int) $vo['current_odometer'] ?>">
                <?= esc($vo['label']) ?> (<?= number_format((int) $vo['current_odometer'], 0, ',', '.') ?> KM)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="pb-field">
          <label for="driver_id" class="pb-label"><?= esc(t('fleet.official_driver_label')) ?></label>
          <select id="driver_id" name="driver_id" class="pb-select" <?= $order['service_type'] === 'LEPAS_KUNCI' ? '' : 'required' ?>>
            <?php if ($order['service_type'] === 'LEPAS_KUNCI'): ?>
              <option value=""><?= esc(t('fleet.self_drive_no_driver')) ?></option>
            <?php else: ?>
              <option value=""><?= esc(t('fleet.select_driver_ph')) ?></option>
              <?php foreach ($drivers as $dr): ?>
                <option value="<?= (int) $dr['id'] ?>"><?= esc($dr['full_name']) ?> (<?= esc($dr['driver_code']) ?>)</option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>
      </div>

      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="departure_odometer" class="pb-label"><?= esc(t('fleet.dep_odo_label')) ?></label>
          <input type="text" inputmode="numeric" data-num id="departure_odometer" name="departure_odometer" class="pb-input pb-mono" value="<?= number_format((int) $firstVehicle['current_odometer'], 0, ',', '.') ?>" required>
        </div>

        <div class="pb-field">
          <label for="fuel_level" class="pb-label"><?= esc(t('fleet.init_fuel_label')) ?></label>
          <select id="fuel_level" name="fuel_level" class="pb-select" required>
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
          <label for="fuel_allowance" class="pb-label"><?= esc(t('fleet.fuel_cash_label')) ?></label>
          <div class="pb-input-group">
            <span class="pb-input-prefix" aria-hidden="true">Rp</span>
            <input type="text" inputmode="numeric" data-currency id="fuel_allowance" name="fuel_allowance" class="pb-input pb-mono" value="<?= number_format($initFuelCash, 0, ',', '.') ?>" required>
          </div>
        </div>

        <div class="pb-field">
          <label for="toll_parking_allowance" class="pb-label"><?= esc(t('fleet.toll_cash_label')) ?></label>
          <div class="pb-input-group">
            <span class="pb-input-prefix" aria-hidden="true">Rp</span>
            <input type="text" inputmode="numeric" data-currency id="toll_parking_allowance" name="toll_parking_allowance" class="pb-input pb-mono" value="<?= number_format($initTollCash, 0, ',', '.') ?>" required>
          </div>
        </div>
      </div>

      <div class="pb-field">
        <label for="notes" class="pb-label"><?= esc(t('fleet.dep_notes_label')) ?></label>
        <textarea id="notes" name="notes" class="pb-textarea" placeholder="<?= esc(t('fleet.dep_notes_ph')) ?>"></textarea>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 8px;">
        <a href="<?= base_url('sales/orders/show/' . $order['id']) ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.cancel')) ?></a>
        <button type="submit" class="pb-btn pb-btn-primary pb-btn-lg" data-loading-text="<?= esc(t('fleet.issuing_spk')) ?>"><?= esc(t('fleet.issue_spk_btn')) ?></button>
      </div>
    </form>
  </section>

  <aside class="pb-card pb-card-surface" aria-labelledby="kasbon-box-title">
    <div class="pb-card-head"><h2 id="kasbon-box-title"><?= esc(t('fleet.kasbon_summary_title')) ?></h2></div>
    <div class="pb-kv-list">
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('fleet.fuel_cash_label')) ?></span><strong class="pb-price" id="spk-fuel">Rp <?= number_format($initFuelCash, 0, ',', '.') ?></strong></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('fleet.toll_cash_label')) ?></span><strong class="pb-price" id="spk-toll">Rp <?= number_format($initTollCash, 0, ',', '.') ?></strong></div>
      <div class="pb-kv-row">
        <span class="pb-strong"><?= esc(t('fleet.total_kasbon_label')) ?></span>
        <span class="pb-price text-lg" id="spk-total">Rp <?= number_format($initFuelCash + $initTollCash, 0, ',', '.') ?></span>
      </div>
    </div>
    <p class="pb-help" style="margin-top: 12px;"><?= esc(t('fleet.kasbon_journal_help')) ?></p>
  </aside>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script nonce="<?= esc(csp_nonce()) ?>">
document.addEventListener('DOMContentLoaded', function () {
  var vehEl = document.getElementById('vehicle_id');
  var odoEl = document.getElementById('departure_odometer');
  var fuelEl = document.getElementById('fuel_allowance');
  var tollEl = document.getElementById('toll_parking_allowance');

  function fmt(n) {
    return window.pbFormatInt ? window.pbFormatInt(n) : Math.round(n).toLocaleString('id-ID');
  }

  function parseVal(el) {
    return window.pbParseNum ? window.pbParseNum(el.value) : (parseFloat(el.value || '0') || 0);
  }

  function syncKasbon() {
    var f = Math.max(0, parseVal(fuelEl));
    var t = Math.max(0, parseVal(tollEl));
    document.getElementById('spk-fuel').textContent = 'Rp ' + fmt(f);
    document.getElementById('spk-toll').textContent = 'Rp ' + fmt(t);
    document.getElementById('spk-total').textContent = 'Rp ' + fmt(f + t);
  }

  if (vehEl && odoEl) {
    vehEl.addEventListener('change', function () {
      var opt = vehEl.options[vehEl.selectedIndex];
      var km = opt ? parseInt(opt.getAttribute('data-km') || '0', 10) : 0;
      odoEl.value = fmt(km);
    });
  }
  if (fuelEl) fuelEl.addEventListener('input', syncKasbon);
  if (tollEl) tollEl.addEventListener('input', syncKasbon);
  syncKasbon();
});
</script>
<?= $this->endSection() ?>
