<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $dispatch
 * @var array<string, mixed>|null $depChecklist
 */
?>

<?= $this->section('content') ?>

<?php
$startKm       = (int) ($depChecklist['odometer_reading'] ?? $dispatch['current_odometer']);
$lastServiceKm = (int) $dispatch['last_service_km'];
$intervalKm    = (int) ($dispatch['service_interval_km'] ?: 5000);
?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('fleet.return_title')) ?></h1>
    <p class="pb-page-subtitle">
      <?= esc(t('sales.col_spk_no')) ?>: <strong class="pb-mono"><?= esc($dispatch['dispatch_number']) ?></strong> · <?= esc(t('common.units')) ?>: <span class="pb-plate"><?= esc($dispatch['police_number']) ?></span>
    </p>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('fleet/dispatches/show/' . $dispatch['id']) ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
  </div>
</div>

<div class="pb-split">
  <section class="pb-card pb-card-elevated" aria-labelledby="ret-form-title">
    <div class="pb-card-head">
      <h2 id="ret-form-title"><?= esc(t('fleet.return_section')) ?></h2>
    </div>

    <form action="<?= base_url('fleet/checklists/store') ?>" method="post" class="pb-form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="trip_dispatch_id" value="<?= (int) $dispatch['id'] ?>">

      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="dep-km-view" class="pb-label"><?= esc(t('fleet.dep_odo_label')) ?></label>
          <input type="text" id="dep-km-view" class="pb-input pb-mono" value="<?= number_format($startKm, 0, ',', '.') ?>" readonly>
        </div>

        <div class="pb-field">
          <label for="return_odometer" class="pb-label"><?= esc(t('fleet.ret_odo_label')) ?></label>
          <input
            type="text"
            inputmode="numeric"
            data-num
            id="return_odometer"
            name="return_odometer"
            class="pb-input pb-mono"
            value="<?= number_format($startKm + 350, 0, ',', '.') ?>"
            required>
        </div>
      </div>

      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="ret-fuel" class="pb-label"><?= esc(t('fleet.ret_fuel_label')) ?></label>
          <select id="ret-fuel" name="fuel_level" class="pb-select" required>
            <option value="F" selected><?= esc(t('fleet.fuel_full')) ?></option>
            <option value="3/4"><?= esc(t('fleet.fuel_34')) ?></option>
            <option value="1/2"><?= esc(t('fleet.fuel_12')) ?></option>
            <option value="1/4"><?= esc(t('fleet.fuel_14')) ?></option>
            <option value="E"><?= esc(t('fleet.fuel_empty')) ?></option>
          </select>
        </div>

        <div class="pb-field">
          <label for="return_notes" class="pb-label"><?= esc(t('fleet.ret_keys_label')) ?></label>
          <input type="text" id="return_notes" name="return_notes" class="pb-input" placeholder="<?= esc(t('fleet.ret_keys_ph')) ?>">
        </div>
      </div>

      <div class="pb-field">
        <label for="body_condition" class="pb-label"><?= esc(t('fleet.body_cond_label')) ?></label>
        <textarea id="body_condition" name="body_condition" class="pb-textarea" required><?= esc(t('fleet.body_cond_default')) ?></textarea>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 8px;">
        <a href="<?= base_url('fleet/dispatches/show/' . $dispatch['id']) ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.cancel')) ?></a>
        <button type="submit" class="pb-btn pb-btn-success pb-btn-lg" data-loading-text="<?= esc(t('fleet.saving_return')) ?>"><?= esc(t('fleet.save_return_btn')) ?></button>
      </div>
    </form>
  </section>

  <aside class="pb-card pb-card-surface" aria-labelledby="odo-eval-title">
    <div class="pb-card-head">
      <h2 id="odo-eval-title"><?= esc(t('fleet.odo_eval_title')) ?></h2>
    </div>
    <div class="pb-kv-list">
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('fleet.this_trip_dist')) ?></span><strong class="pb-mono" id="calc-trip-km">350 KM</strong></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('fleet.last_service_km')) ?></span><span class="pb-mono"><?= number_format($lastServiceKm, 0, ',', '.') ?> KM</span></div>
      <div class="pb-kv-row"><span class="pb-strong"><?= esc(t('fleet.accum_since_svc')) ?></span><strong class="pb-mono" id="calc-since-km">0 KM</strong></div>
    </div>

    <div id="maint-status-banner" class="pb-alert pb-alert-success" style="margin-top: 14px; margin-bottom: 0;">
      <div id="maint-status-text"><?= esc(t('fleet.odo_safe_msg', [number_format($intervalKm, 0, ',', '.')])) ?></div>
    </div>
  </aside>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script nonce="<?= esc(csp_nonce()) ?>">
  document.addEventListener('DOMContentLoaded', function() {
    var depKm = <?= $startKm ?>;
    var lastSvc = <?= $lastServiceKm ?>;
    var interval = <?= $intervalKm ?>;
    var retEl = document.getElementById('return_odometer');
    var banner = document.getElementById('maint-status-banner');
    var textEl = document.getElementById('maint-status-text');

    var msgSafe = <?= json_encode(t('fleet.odo_safe_msg', ['{0}']), JSON_UNESCAPED_UNICODE) ?>;
    var msgWarn = <?= json_encode(t('fleet.odo_warn_msg', ['{0}']), JSON_UNESCAPED_UNICODE) ?>;
    var msgDue = <?= json_encode(t('fleet.odo_due_msg', ['{0}']), JSON_UNESCAPED_UNICODE) ?>;

    function fmt(n) {
      return window.pbFormatInt ? window.pbFormatInt(n) : Math.round(n).toLocaleString('id-ID');
    }

    function updateOdo() {
      var raw = window.pbParseNum ? window.pbParseNum(retEl.value) : parseInt(retEl.value || String(depKm), 10);
      var ret = Math.max(depKm, Math.round(raw || depKm));
      var trip = ret - depKm;
      var since = ret - lastSvc;

      document.getElementById('calc-trip-km').textContent = fmt(trip) + ' KM';
      document.getElementById('calc-since-km').textContent = fmt(since) + ' KM';

      if (since >= interval) {
        banner.className = 'pb-alert pb-alert-error';
        textEl.textContent = msgDue.replace('{0}', fmt(since));
      } else if (since >= interval - 500) {
        banner.className = 'pb-alert pb-alert-warning';
        textEl.textContent = msgWarn.replace('{0}', fmt(interval - since));
      } else {
        banner.className = 'pb-alert pb-alert-success';
        textEl.textContent = msgSafe.replace('{0}', fmt(interval));
      }
    }

    if (retEl) {
      retEl.addEventListener('input', updateOdo);
      updateOdo();
    }
  });
</script>
<?= $this->endSection() ?>