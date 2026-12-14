<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var string $selectedStatus
 * @var int $pendingDpCount
 * @var list<array<string, mixed>> $orders
 */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('sales.orders_title')) ?></h1>
  </div>
  <?php if (can('sales.create')): ?>
    <div class="pb-page-actions">
      <a href="<?= base_url('sales/orders/create') ?>" class="pb-btn pb-btn-primary"><?= esc(t('sales.new_contract')) ?></a>
    </div>
  <?php endif; ?>
</div>

<div class="pb-filter-bar" role="group" aria-label="<?= esc(t('common.filter')) ?>">
  <a href="<?= base_url('sales/orders') ?>" class="pb-chip <?= $selectedStatus === '' ? 'is-active' : '' ?>"><?= esc(t('common.all')) ?></a>
  <?php foreach (['Reserved', 'Confirmed', 'InTrip', 'Returned', 'Closed', 'Cancelled'] as $stKey): ?>
    <a href="<?= base_url('sales/orders?status=' . $stKey) ?>" class="pb-chip <?= $selectedStatus === $stKey ? 'is-active' : '' ?>">
      <?= esc(status_label($stKey)) ?>
      <?php if ($stKey === 'Reserved' && ! empty($pendingDpCount)): ?>
        <span class="pb-nav-count"><?= (int) $pendingDpCount ?></span>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('sales.orders_title')) ?>">
  <?php if (empty($orders)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('sales.empty_orders_title')) ?></h2>
      <p><?= esc(t('sales.empty_orders_desc')) ?></p>
      <?php if (can('sales.create')): ?>
        <a href="<?= base_url('sales/orders/create') ?>" class="pb-btn pb-btn-primary"><?= esc(t('sales.new_contract')) ?></a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('sales.search_orders')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('sales.col_contract_no')) ?></th>
            <th><?= esc(t('sales.col_customer')) ?></th>
            <th><?= esc(t('sales.col_schedule_service')) ?></th>
            <th><?= esc(t('sales.col_value_balance')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
            <th data-nosort><?= esc(t('common.actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $ro): ?>
            <?php
              $status = (string) $ro['status'];
              $badgeClass = match ($status) {
                  'Confirmed', 'Closed' => 'pb-badge-success',
                  'InTrip', 'Returned'  => 'pb-badge-promo',
                  'Cancelled'           => 'pb-badge-error',
                  default               => 'pb-badge-warning',
              };
            ?>
            <tr>
              <td data-sort-value="<?= (int) $ro['id'] ?>">
                <a href="<?= base_url('sales/orders/show/' . $ro['id']) ?>" class="pb-mono pb-link-strong"><?= esc($ro['order_number']) ?></a>
              </td>
              <td>
                <div class="pb-strong"><?= esc($ro['customer_name']) ?></div>
              </td>
              <td>
                <div><?= date('d/m/Y H:i', strtotime((string) $ro['start_datetime'])) ?> <?= esc(t('common.to')) ?> <?= date('d/m/Y H:i', strtotime((string) $ro['end_datetime'])) ?></div>
                <div class="pb-muted text-xs">
                  <?= (int) $ro['duration_hours'] ?> <?= esc(t('common.hours')) ?> · <?= esc(status_label((string) $ro['service_type'])) ?>
                </div>
              </td>
              <td data-sort-value="<?= (float) $ro['total_amount'] ?>">
                <div class="pb-price">Rp <?= number_format((float) $ro['total_amount'], 0, ',', '.') ?></div>
                <?php if ($status === 'Cancelled'): ?>
                  <div class="text-xs pb-muted"><?= esc(status_label('Cancelled')) ?></div>
                <?php elseif ((float) $ro['balance_due'] > 0): ?>
                  <div class="text-xs pb-text-error"><?= esc(t('common.remaining')) ?> Rp <?= number_format((float) $ro['balance_due'], 0, ',', '.') ?></div>
                <?php else: ?>
                  <div class="text-xs pb-text-success pb-strong"><?= esc(t('common.paid_full')) ?></div>
                <?php endif; ?>
              </td>
              <td><span class="pb-badge <?= $badgeClass ?>"><?= esc(status_label($status)) ?></span></td>
              <td>
                <div style="display: flex; gap: 4px;">
                  <a href="<?= base_url('sales/orders/show/' . $ro['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('common.detail')) ?></a>
                  <a href="<?= base_url('sales/orders/print/' . $ro['id']) ?>" target="_blank" rel="noopener" class="pb-btn pb-btn-secondary pb-btn-sm" aria-label="<?= esc(t('common.print') . ' ' . $ro['order_number']) ?>"><?= esc(t('common.print')) ?></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
