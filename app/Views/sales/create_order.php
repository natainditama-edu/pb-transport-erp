<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var list<array<string, mixed>> $customers
 * @var list<array<string, mixed>> $categories
 * @var list<array<string, mixed>> $vendors
 * @var string $prefillStart
 * @var string $prefillEnd
 */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('sales.create_title')) ?></h1>
  </div>
  <div class="pb-page-actions">
    <?php if (can('master.customers.manage')): ?>
      <button type="button" class="pb-btn pb-btn-secondary" data-dialog-open="dialog-quick-customer"><?= esc(t('sales.new_customer_btn')) ?></button>
    <?php endif; ?>
    <a href="<?= base_url('sales/orders') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
  </div>
</div>

<div class="pb-split">
  <section class="pb-card pb-card-elevated" aria-labelledby="form-order-title">
    <div class="pb-card-head">
      <h2 id="form-order-title"><?= esc(t('sales.reservation_section')) ?></h2>
    </div>

    <form action="<?= base_url('sales/orders/store') ?>" method="post" id="rental-order-form" class="pb-form-grid">
      <?= csrf_field() ?>

      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="customer_id" class="pb-label"><?= esc(t('sales.customer_label')) ?></label>
          <select id="customer_id" name="customer_id" class="pb-select" required>
            <option value=""><?= esc(t('sales.customer_placeholder')) ?></option>
            <?php foreach ($customers as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) old('customer_id', (string) ($prefillCustomerId ?? 0)) === (int) $c['id'] ? 'selected' : '' ?>>
                <?= esc($c['name']) ?> (<?= esc($c['phone']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="pb-field">
          <label for="service_type" class="pb-label"><?= esc(t('sales.service_type_label')) ?></label>
          <select id="service_type" name="service_type" class="pb-select" required>
            <option value="WITH_DRIVER" selected><?= esc(status_label('WITH_DRIVER')) ?></option>
            <option value="SELF_DRIVE"><?= esc(status_label('SELF_DRIVE')) ?></option>
          </select>
        </div>
      </div>

      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="start_datetime" class="pb-label"><?= esc(t('sales.start_dt_label')) ?></label>
          <input
            type="text"
            id="start_datetime"
            name="start_datetime"
            class="pb-input"
            data-datetimepicker
            value="<?= esc((string) old('start_datetime', $prefillStart ?? date('Y-m-d\TH:i', strtotime('+1 day 08:00')))) ?>"
            required>
        </div>

        <div class="pb-field">
          <label for="end_datetime" class="pb-label"><?= esc(t('sales.end_dt_label')) ?></label>
          <input
            type="text"
            id="end_datetime"
            name="end_datetime"
            class="pb-input"
            data-datetimepicker
            value="<?= esc((string) old('end_datetime', $prefillEnd ?? date('Y-m-d\TH:i', strtotime('+4 days 18:00')))) ?>"
            required>
        </div>
      </div>

      <div class="pb-form-grid pb-form-grid-3">
        <div class="pb-field">
          <label for="category_id" class="pb-label"><?= esc(t('sales.category_label')) ?></label>
          <select id="category_id" name="category_id" class="pb-select" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>" data-base-rate="<?= (int) round((float) $cat['base_hourly_rate']) ?>">
                <?= esc($cat['category_name']) ?> (<?= (int) $cat['seat_capacity'] ?> <?= esc(t('common.seats')) ?> · <?= (int) ($cat['available_units'] ?? 0) ?>/<?= (int) ($cat['internal_units'] ?? 0) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="pb-field">
          <label for="requested_qty" class="pb-label"><?= esc(t('sales.qty_label')) ?></label>
          <input type="text" id="requested_qty" name="requested_qty" class="pb-input" data-num value="1" required>
        </div>

        <div class="pb-field">
          <label for="hourly_rate" class="pb-label"><?= esc(t('sales.hourly_rate_label')) ?></label>
          <input type="text" id="hourly_rate" name="hourly_rate" class="pb-input" data-currency value="55000" required>
        </div>
      </div>

      <div class="pb-field">
        <label for="partner_vendor_id" class="pb-label"><?= esc(t('sales.backup_vendor_label')) ?></label>
        <select id="partner_vendor_id" name="partner_vendor_id" class="pb-select">
          <?php foreach ($vendors as $v): ?>
            <option value="<?= (int) $v['id'] ?>"><?= esc($v['vendor_name']) ?> (<?= esc($v['contact_person']) ?> · <?= esc($v['phone_number']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if (can('finance.verify_dp')): ?>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="initial_payment_mode" class="pb-label"><?= esc(t('sales.initial_payment_label')) ?></label>
            <select id="initial_payment_mode" name="initial_payment_mode" class="pb-select">
              <option value="NONE"><?= esc(t('sales.pay_mode_none')) ?></option>
              <option value="DP_50"><?= esc(t('sales.pay_mode_dp50')) ?></option>
              <option value="FULL_100"><?= esc(t('sales.pay_mode_full100')) ?></option>
            </select>
          </div>
          <div class="pb-field">
            <label for="payment_reference" class="pb-label"><?= esc(t('finance.transfer_ref_label')) ?></label>
            <input type="text" id="payment_reference" name="payment_reference" class="pb-input pb-mono" maxlength="60" placeholder="<?= esc(t('finance.transfer_ref_ph')) ?>">
          </div>
        </div>
      <?php endif; ?>

      <div class="pb-field">
        <label for="notes" class="pb-label"><?= esc(t('sales.route_notes_label')) ?></label>
        <textarea id="notes" name="notes" class="pb-textarea" placeholder="<?= esc(t('sales.route_notes_ph')) ?>"></textarea>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 4px;">
        <a href="<?= base_url('sales/orders') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.cancel')) ?></a>
        <button type="submit" class="pb-btn pb-btn-primary pb-btn-lg" data-loading-text="<?= esc(t('sales.saving_contract')) ?>"><?= esc(t('sales.save_contract')) ?></button>
      </div>
    </form>
  </section>

  <aside class="pb-card pb-card-surface" aria-labelledby="calc-heading">
    <div class="pb-card-head">
      <h2 id="calc-heading"><?= esc(t('sales.summary_title')) ?></h2>
    </div>

    <div class="pb-kv-list">
      <div class="pb-kv-row">
        <span class="pb-muted"><?= esc(t('sales.duration_label')) ?></span>
        <strong id="est-hours">12 <?= esc(t('common.hours')) ?></strong>
      </div>
      <div class="pb-kv-row">
        <span class="pb-muted"><?= esc(t('sales.fleet_count_label')) ?></span>
        <strong id="est-qty">1 <?= esc(t('common.units')) ?></strong>
      </div>
      <div class="pb-kv-row">
        <span class="pb-muted"><?= esc(t('sales.rate_per_hour_label')) ?></span>
        <strong id="est-rate">Rp 55.000</strong>
      </div>
      <div class="pb-kv-row">
        <span class="pb-strong"><?= esc(t('sales.total_contract_label')) ?></span>
        <span class="pb-price text-lg" id="est-total">Rp 660.000</span>
      </div>
      <div class="pb-kv-row">
        <span class="pb-strong" style="color: var(--pb-red);"><?= esc(t('sales.min_dp_label')) ?></span>
        <span class="pb-price" style="color: var(--pb-red);" id="est-dp">Rp 330.000</span>
      </div>
    </div>

    <p class="pb-help" style="margin-top: 12px;">
      <?= esc(t('sales.dp_lock_help')) ?>
    </p>
  </aside>
</div>

<?php if (can('master.customers.manage')): ?>
  <dialog id="dialog-quick-customer" class="pb-dialog" aria-labelledby="dlg-cust-title">
    <form action="<?= base_url('master/customers/store') ?>" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="redirect_to" value="sales/orders/create">
      <div class="pb-dialog-head">
        <h2 id="dlg-cust-title"><?= esc(t('sales.quick_cust_title')) ?></h2>
        <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
      </div>
      <div class="pb-dialog-body pb-form-grid">
        <div class="pb-field">
          <label for="qc-name" class="pb-label"><?= esc(t('sales.cust_name_label')) ?></label>
          <input type="text" id="qc-name" name="name" class="pb-input" required>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="qc-phone" class="pb-label"><?= esc(t('sales.cust_phone_label')) ?></label>
            <input type="tel" id="qc-phone" name="phone" class="pb-input" placeholder="081234567890" required>
          </div>
          <div class="pb-field">
            <label for="qc-id" class="pb-label"><?= esc(t('sales.cust_id_label')) ?></label>
            <input type="text" id="qc-id" name="identity_number" class="pb-input pb-mono" required>
          </div>
        </div>
        <div class="pb-field">
          <label for="qc-addr" class="pb-label"><?= esc(t('sales.cust_addr_label')) ?></label>
          <input type="text" id="qc-addr" name="address" class="pb-input" placeholder="<?= esc(t('master.cust_addr_ph')) ?>">
        </div>
      </div>
      <div class="pb-dialog-foot">
        <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
        <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('sales.save_customer')) ?></button>
      </div>
    </form>
  </dialog>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script nonce="<?= esc(csp_nonce()) ?>">
  document.addEventListener('DOMContentLoaded', function() {
    var startEl = document.querySelector('input[name="start_datetime"]');
    var endEl = document.querySelector('input[name="end_datetime"]');
    var catEl = document.getElementById('category_id');
    var svcEl = document.getElementById('service_type');
    var qtyEl = document.querySelector('input[name="requested_qty"]');
    var rateEl = document.querySelector('input[name="hourly_rate"]');

    function syncDefaultRate() {
      var opt = catEl.options[catEl.selectedIndex];
      var base = parseFloat(opt ? opt.getAttribute('data-base-rate') : '35000') || 35000;
      var driverAdd = svcEl.value === 'WITH_DRIVER' ? 20000 : 0;
      rateEl.value = window.pbFormatInt(base + driverAdd);
      recalc();
    }

    function recalc() {
      var s = new Date(String(startEl.value || '').replace(' ', 'T'));
      var e = new Date(String(endEl.value || '').replace(' ', 'T'));
      var hours = 1;
      if (!isNaN(s.getTime()) && !isNaN(e.getTime()) && e > s) {
        hours = Math.max(1, Math.ceil((e - s) / 3600000));
      }
      var qty = Math.max(1, window.pbParseNum(qtyEl) || 1);
      var rate = Math.max(0, window.pbParseNum(rateEl));
      var total = hours * qty * rate;
      var dp = total * 0.5;

      document.getElementById('est-hours').textContent = hours + ' ' + (window.pbI18n.hoursUnit || 'Jam');
      document.getElementById('est-qty').textContent = qty + ' ' + window.pbI18n.unitsUnit;
      document.getElementById('est-rate').textContent = 'Rp ' + window.pbFormatInt(rate);
      document.getElementById('est-total').textContent = 'Rp ' + window.pbFormatInt(total);
      document.getElementById('est-dp').textContent = 'Rp ' + window.pbFormatInt(dp);
    }

    catEl.addEventListener('change', syncDefaultRate);
    svcEl.addEventListener('change', syncDefaultRate);
    startEl.addEventListener('input', recalc);
    startEl.addEventListener('change', recalc);
    endEl.addEventListener('input', recalc);
    endEl.addEventListener('change', recalc);
    qtyEl.addEventListener('input', recalc);
    rateEl.addEventListener('input', recalc);
    syncDefaultRate();
  });
</script>
<?= $this->endSection() ?>