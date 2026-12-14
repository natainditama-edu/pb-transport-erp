<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$status = (string) $order['status'];
$states = ['Draft', 'Reserved', 'Confirmed', 'InTrip', 'Returned', 'Closed'];
$currentIdx = array_search($status, $states, true);
if ($currentIdx === false) {
    $currentIdx = -1;
}
$activeSpk = null;
foreach ($dispatches as $d) {
    if ($d['status'] === 'Issued') {
        $activeSpk = $d;
        break;
    }
}
?>

<div class="pb-page-head">
  <div>
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
      <h1 class="pb-mono text-2xl"><?= esc($order['order_number']) ?></h1>
      <span class="pb-badge <?= in_array($status, ['Confirmed', 'Closed'], true) ? 'pb-badge-success' : 'pb-badge-promo' ?>">
        <?= esc(status_label($status)) ?>
      </span>
      <span class="pb-badge"><?= esc(status_label((string) $order['service_type'])) ?></span>
    </div>
    <p class="pb-page-subtitle">
      <?= esc(t('sales.recorded_at_by', [date('d/m/Y H:i', strtotime((string) $order['created_at'])), $order['creator_name']])) ?>
    </p>
  </div>

  <div class="pb-page-actions">
    <a href="<?= base_url('sales/orders/print/' . $order['id']) ?>" target="_blank" rel="noopener" class="pb-btn pb-btn-secondary"><?= esc(t('sales.print_agreement')) ?></a>

    <?php if (in_array($status, ['Draft', 'Reserved'], true) && can('finance.verify_dp')): ?>
      <a href="<?= base_url('finance/dp') ?>" class="pb-btn pb-btn-primary"><?= esc(t('dashboard.act_verify_dp')) ?></a>
    <?php elseif ($status === 'Confirmed' && empty($dispatches) && can('fleet.dispatch')): ?>
      <a href="<?= base_url('fleet/dispatches/create/' . $order['id']) ?>" class="pb-btn pb-btn-primary"><?= esc(t('fleet.create_spk_title')) ?></a>
    <?php elseif ($activeSpk && can('fleet.return')): ?>
      <a href="<?= base_url('fleet/checklists/create/' . $activeSpk['id']) ?>" class="pb-btn pb-btn-primary"><?= esc(t('fleet.return_title')) ?></a>
    <?php elseif ($status === 'Returned' && empty($invoice) && can('finance.invoice')): ?>
      <a href="<?= base_url('finance/invoices/create/' . $order['id']) ?>" class="pb-btn pb-btn-primary"><?= esc(t('dashboard.act_create_invoice')) ?></a>
    <?php elseif (! empty($invoice) && $invoice['status'] !== 'Paid' && can('finance.pay_invoice')): ?>
      <a href="<?= base_url('finance/invoices/show/' . $invoice['id']) ?>" class="pb-btn pb-btn-success"><?= esc(t('dashboard.act_pay_invoice')) ?></a>
    <?php endif; ?>
  </div>
</div>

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

<div class="pb-split">
  <div class="pb-stack">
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
              <th><?= esc(t('sales.rate_per_day_label')) ?></th>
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
                <td class="pb-price">Rp <?= number_format((float) $it['daily_rate'], 0, ',', '.') ?></td>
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
          <span class="pb-badge pb-badge-warning"><?= esc(status_label((string) $po['status'])) ?></span>
        </div>
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
          <div>
            <div class="pb-mono pb-strong"><?= esc($po['po_number']) ?> · <?= esc($po['vendor_name']) ?></div>
            <div class="pb-muted text-xs"><?= esc(t('sales.partner_principal')) ?> <strong class="pb-price">Rp <?= number_format((float) $po['total_cost'], 0, ',', '.') ?></strong></div>
          </div>
          <?php if (can('procurement.view')): ?>
            <a href="<?= base_url('procurement/orders/show/' . $po['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('sales.open_po')) ?></a>
          <?php endif; ?>
        </div>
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
                  <td><?= esc($sp['driver_name'] ?? status_label('LEPAS_KUNCI')) ?></td>
                  <td class="pb-price">Rp <?= number_format((float) $sp['fuel_allowance'] + (float) $sp['toll_parking_allowance'], 0, ',', '.') ?></td>
                  <td><span class="pb-badge <?= $sp['status'] === 'Completed' ? 'pb-badge-success' : 'pb-badge-promo' ?>"><?= esc(status_label((string) $sp['status'])) ?></span></td>
                  <td>
                    <?php if (can('fleet.view')): ?>
                      <a href="<?= base_url('fleet/dispatches/show/' . $sp['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('sales.open_spk')) ?></a>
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
      </div>
      <div class="pb-kv-list">
        <div class="pb-kv-row">
          <span class="pb-muted"><?= esc(t('sales.total_contract_label')) ?></span>
          <span class="pb-price">Rp <?= number_format((float) $order['total_amount'], 0, ',', '.') ?></span>
        </div>
        <div class="pb-kv-row">
          <span class="pb-muted"><?= esc(t('sales.verified_dp')) ?></span>
          <span class="pb-price pb-text-success">Rp <?= number_format((float) $order['dp_amount'], 0, ',', '.') ?></span>
        </div>
        <div class="pb-kv-row">
          <span class="pb-strong"><?= esc(t('sales.remaining_settlement')) ?></span>
          <span class="pb-price text-lg <?= (float) $order['balance_due'] > 0 ? 'pb-text-error' : 'pb-text-success' ?>">
            Rp <?= number_format((float) $order['balance_due'], 0, ',', '.') ?>
          </span>
        </div>
      </div>
      <?php if (! empty($invoice)): ?>
        <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--pb-border); display: flex; justify-content: space-between; align-items: center;">
          <span class="pb-mono text-xs"><?= esc($invoice['invoice_number']) ?> (<?= esc(status_label((string) $invoice['status'])) ?>)</span>
          <?php if (can('finance.view')): ?>
            <a href="<?= base_url('finance/invoices/show/' . $invoice['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('sales.view_invoice')) ?></a>
          <?php endif; ?>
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
        <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('sales.start_label')) ?></span><span><?= date('d/m/Y H:i', strtotime((string) $order['start_datetime'])) ?> WITA</span></div>
        <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('sales.end_label')) ?></span><span><?= date('d/m/Y H:i', strtotime((string) $order['end_datetime'])) ?> WITA (<?= (int) $order['duration_days'] ?> <?= esc(t('common.days')) ?>)</span></div>
      </div>
      <?php if (! empty($order['notes'])): ?>
        <p class="pb-muted text-xs" style="margin-top: 12px; background: var(--pb-surface); padding: 8px 10px; border-radius: 8px;">
          <?= esc($order['notes']) ?>
        </p>
      <?php endif; ?>
    </section>
  </div>
</div>

<?= $this->endSection() ?>
