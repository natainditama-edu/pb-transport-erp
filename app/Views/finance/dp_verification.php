<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('finance.dp_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('finance.dp_sub')) ?></p>
  </div>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('finance.dp_title')) ?>">
  <?php if (empty($orders)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('finance.empty_dp_title')) ?></h2>
      <p><?= esc(t('finance.empty_dp_desc')) ?></p>
      <?php if (can('sales.create')): ?>
        <a href="<?= base_url('sales/orders/create') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('dashboard.cta_create_order')) ?></a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('sales.search_orders')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('sales.col_contract_no')) ?></th>
            <th><?= esc(t('sales.col_customer')) ?></th>
            <th><?= esc(t('sales.schedule_heading')) ?></th>
            <th><?= esc(t('sales.total_contract_label')) ?></th>
            <th><?= esc(t('finance.col_min_dp')) ?></th>
            <th><?= esc(t('finance.col_dp_status')) ?></th>
            <th data-nosort><?= esc(t('finance.col_cashier_val')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <?php
              $isVerified = in_array($o['status'], ['Confirmed', 'InTrip', 'Returned', 'Closed'], true);
              $minDp      = round(((float) $o['total_amount']) * 0.50, 2);
            ?>
            <tr>
              <td data-sort-value="<?= (int) $o['id'] ?>">
                <a href="<?= base_url('sales/orders/show/' . $o['id']) ?>" class="pb-mono pb-strong" style="color: var(--pb-text);">
                  <?= esc($o['order_number']) ?>
                </a>
              </td>
              <td>
                <div class="pb-strong"><?= esc($o['customer_name']) ?></div>
                <div class="pb-muted text-xs"><?= esc($o['customer_phone']) ?></div>
              </td>
              <td>
                <?= date('d/m/Y H:i', strtotime((string) $o['start_datetime'])) ?> <?= esc(t('common.to')) ?> <?= date('d/m/Y H:i', strtotime((string) $o['end_datetime'])) ?>
              </td>
              <td class="pb-price" data-sort-value="<?= (float) $o['total_amount'] ?>">Rp <?= number_format((float) $o['total_amount'], 0, ',', '.') ?></td>
              <td class="pb-price" style="color: var(--pb-red);">
                Rp <?= number_format($isVerified ? (float) $o['dp_amount'] : $minDp, 0, ',', '.') ?>
              </td>
              <td>
                <?php if ($isVerified): ?>
                  <span class="pb-badge pb-badge-success"><?= esc(t('common.verified')) ?></span>
                <?php else: ?>
                  <span class="pb-badge pb-badge-warning"><?= esc(status_label('Reserved')) ?></span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (! $isVerified && can('finance.verify_dp')): ?>
                  <form action="<?= base_url('finance/dp/verify/' . $o['id']) ?>" method="post" style="display: flex; gap: 6px; align-items: center;">
                    <?= csrf_field() ?>
                    <label for="ref-dp-<?= (int) $o['id'] ?>" class="sr-only"><?= esc(t('finance.transfer_ref_ph') . ' ' . $o['order_number']) ?></label>
                    <input
                      type="text"
                      id="ref-dp-<?= (int) $o['id'] ?>"
                      name="payment_reference"
                      class="pb-input pb-mono"
                      style="width: 148px;"
                      value="BCA-<?= date('mdHi') ?>"
                      placeholder="<?= esc(t('finance.transfer_ref_ph')) ?>"
                    >
                    <button type="submit" class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('finance.validate_dp_btn')) ?></button>
                  </form>
                <?php elseif (! $isVerified): ?>
                  <span class="pb-muted text-xs"><?= esc(t('common.waiting_cashier')) ?></span>
                <?php else: ?>
                  <span class="pb-muted text-xs"><?= esc(t('finance.schedule_locked')) ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
