<?= $this->extend('layouts/main') ?>
<?php
/** @var array<string, mixed> $order */
?>

<?= $this->section('content') ?>

<?php
$gross      = (float) $order['total_amount'];
$dpPaid     = (float) $order['dp_amount'];
$initialNet = max(0.0, $gross - $dpPaid);
?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('finance.create_inv_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('dashboard.col_contract')) ?>: <strong class="pb-mono"><?= esc($order['order_number']) ?></strong> · <?= esc(t('sales.col_customer')) ?>: <?= esc($order['customer_name']) ?></p>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('sales/orders/show/' . $order['id']) ?>" class="pb-btn pb-btn-secondary"><?= esc(t('fleet.back_to_contract')) ?></a>
  </div>
</div>

<div class="pb-split">
  <section class="pb-card pb-card-elevated" aria-labelledby="inv-form-title">
    <div class="pb-card-head">
      <h2 id="inv-form-title"><?= esc(t('finance.calc_section')) ?></h2>
    </div>

    <?php if ($dpPaid >= $gross && $gross > 0): ?>
      <div class="pb-alert pb-alert-success" style="margin-bottom: 1rem;">
        <span><?= esc(t('finance.paid_upfront_notice')) ?></span>
      </div>
    <?php endif; ?>

    <form action="<?= base_url('finance/invoices/store') ?>" method="post" class="pb-form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="rental_order_id" value="<?= (int) $order['id'] ?>">
      <input type="hidden" name="customer_id" value="<?= (int) $order['customer_id'] ?>">
      <input type="hidden" id="gross_amount" name="gross_amount" value="<?= $gross ?>">
      <input type="hidden" id="dp_amount" name="dp_amount" value="<?= $dpPaid ?>">

      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="extra_charges" class="pb-label"><?= esc(t('finance.extra_charges_label')) ?></label>
          <div class="pb-input-group">
            <span class="pb-input-prefix" aria-hidden="true">Rp</span>
            <input type="text" inputmode="numeric" data-currency id="extra_charges" name="extra_charges" class="pb-input pb-mono" value="0">
          </div>
        </div>

        <div class="pb-field">
          <label for="discount" class="pb-label"><?= esc(t('finance.discount_label')) ?></label>
          <div class="pb-input-group">
            <span class="pb-input-prefix" aria-hidden="true">Rp</span>
            <input type="text" inputmode="numeric" data-currency id="discount" name="discount" class="pb-input pb-mono" value="0">
          </div>
        </div>
      </div>

      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="extra_description" class="pb-label"><?= esc(t('finance.extra_desc_label')) ?></label>
          <input type="text" id="extra_description" name="extra_description" class="pb-input" placeholder="<?= esc(t('finance.extra_desc_ph')) ?>">
        </div>

        <div class="pb-field">
          <label for="due_date" class="pb-label"><?= esc(t('finance.due_date_label')) ?></label>
          <input type="text" data-datepicker id="due_date" name="due_date" class="pb-input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required>
        </div>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 8px;">
        <a href="<?= base_url('sales/orders/show/' . $order['id']) ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.cancel')) ?></a>
        <button type="submit" class="pb-btn pb-btn-primary pb-btn-lg" data-loading-text="<?= esc(t('finance.posting_inv')) ?>"><?= esc(t('finance.post_inv_btn')) ?></button>
      </div>
    </form>
  </section>

  <aside class="pb-card pb-card-surface" aria-labelledby="inv-calc-title">
    <div class="pb-card-head">
      <h2 id="inv-calc-title"><?= esc(t('finance.inv_summary_title')) ?></h2>
    </div>
    <div class="pb-kv-list">
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('sales.total_contract_label')) ?></span><span class="pb-price">Rp <?= number_format($gross, 0, ',', '.') ?></span></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('finance.extra_short')) ?></span><span class="pb-price" id="lbl-extra">+ Rp 0</span></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('finance.discount_short')) ?></span><span class="pb-price" id="lbl-disc">- Rp 0</span></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('sales.dp_received')) ?></span><span class="pb-price" style="color: var(--pb-success);">- Rp <?= number_format($dpPaid, 0, ',', '.') ?></span></div>
      <div class="pb-kv-row">
        <span class="pb-strong"><?= esc(t('finance.net_ar_billed')) ?></span>
        <span class="pb-price text-xl" style="color: var(--pb-red);" id="lbl-net">Rp <?= number_format($initialNet, 0, ',', '.') ?></span>
      </div>
    </div>
  </aside>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script nonce="<?= esc(csp_nonce()) ?>">
  document.addEventListener('DOMContentLoaded', function() {
    var gross = <?= $gross ?>;
    var dp = <?= $dpPaid ?>;
    var extraEl = document.getElementById('extra_charges');
    var discEl = document.getElementById('discount');

    function fmt(n) {
      return window.pbFormatInt ? window.pbFormatInt(n) : Math.round(n).toLocaleString('id-ID');
    }

    function parseVal(el) {
      return window.pbParseNum ? window.pbParseNum(el.value) : (parseFloat(el.value || '0') || 0);
    }

    function calc() {
      var ex = Math.max(0, parseVal(extraEl));
      var dc = Math.max(0, parseVal(discEl));
      var grand = Math.max(0, gross + ex - dc);
      var net = Math.max(0, grand - dp);
      document.getElementById('lbl-extra').textContent = '+ Rp ' + fmt(ex);
      document.getElementById('lbl-disc').textContent = '- Rp ' + fmt(dc);
      document.getElementById('lbl-net').textContent = 'Rp ' + fmt(net);
    }

    if (extraEl) extraEl.addEventListener('input', calc);
    if (discEl) discEl.addEventListener('input', calc);
    calc();
  });
</script>
<?= $this->endSection() ?>