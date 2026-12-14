<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var float $totalRevenue
 * @var float $totalPartnerCost
 * @var float $totalDriverAdvance
 * @var float $totalNetProfit
 * @var list<array<string, mixed>> $orders
 */
?>

<?= $this->section('content') ?>

<?php if (can('accounting.view')): ?>
  <nav class="pb-subnav" aria-label="<?= esc(t('nav.reports')) ?>">
    <a href="<?= base_url('accounting/reports') ?>" class="pb-chip"><?= esc(t('nav.reports')) ?></a>
    <a href="<?= base_url('finance/profit') ?>" class="pb-chip" aria-current="page"><?= esc(t('nav.profit')) ?></a>
  </nav>
<?php endif; ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('finance.profit_title')) ?></h1>
  </div>
</div>

<div class="pb-grid-4" style="margin-bottom: 20px;">
  <div class="pb-card pb-card-surface">
    <div class="pb-label-upper"><?= esc(t('finance.gross_revenue')) ?></div>
    <div class="pb-price text-xl" style="margin-top: 4px;">Rp <?= number_format((float) $totalRevenue, 0, ',', '.') ?></div>
  </div>
  <div class="pb-card pb-card-surface">
    <div class="pb-label-upper"><?= esc(t('finance.partner_cost_total')) ?></div>
    <div class="pb-price text-xl" style="margin-top: 4px; color: var(--pb-error);">- Rp <?= number_format((float) $totalPartnerCost, 0, ',', '.') ?></div>
  </div>
  <div class="pb-card pb-card-surface">
    <div class="pb-label-upper"><?= esc(t('finance.driver_kasbon_total')) ?></div>
    <div class="pb-price text-xl" style="margin-top: 4px; color: var(--pb-warning);">- Rp <?= number_format((float) $totalDriverAdvance, 0, ',', '.') ?></div>
  </div>
  <div class="pb-card pb-card-elevated">
    <div class="pb-label-upper"><?= esc(t('finance.net_profit_pb')) ?></div>
    <div class="pb-price text-xl" style="margin-top: 4px; color: var(--pb-success);">Rp <?= number_format((float) $totalNetProfit, 0, ',', '.') ?></div>
  </div>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('finance.profit_title')) ?>">
  <?php if (empty($orders)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('finance.empty_profit_title')) ?></h2>
      <p><?= esc(t('finance.empty_profit_desc')) ?></p>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('sales.search_orders')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('sales.col_contract_no')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
            <th><?= esc(t('sales.total_contract_label')) ?></th>
            <th><?= esc(t('finance.partner_cost_total')) ?></th>
            <th><?= esc(t('sales.col_cash_advance')) ?></th>
            <th><?= esc(t('finance.net_profit_pb')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $ord): ?>
            <tr>
              <td data-sort-value="<?= (int) $ord['id'] ?>">
                <a href="<?= base_url('sales/orders/show/' . (int) $ord['id']) ?>" class="pb-mono pb-link-strong"><?= esc($ord['order_number']) ?></a>
                <div class="pb-muted text-xs"><?= esc($ord['customer_name']) ?></div>
              </td>
              <td><span class="pb-badge"><?= esc(status_label((string) $ord['status'])) ?></span></td>
              <td class="pb-price" data-sort-value="<?= (float) $ord['total_amount'] ?>">Rp <?= number_format((float) $ord['total_amount'], 0, ',', '.') ?></td>
              <td class="pb-price" style="color: var(--pb-error);">
                <?= (float) $ord['partner_cost'] > 0 ? '- Rp ' . number_format((float) $ord['partner_cost'], 0, ',', '.') : 'Rp 0' ?>
              </td>
              <td class="pb-price" style="color: var(--pb-warning);">
                <?= (float) $ord['driver_advance'] > 0 ? '- Rp ' . number_format((float) $ord['driver_advance'], 0, ',', '.') : 'Rp 0' ?>
              </td>
              <td class="pb-price" style="color: var(--pb-success);" data-sort-value="<?= (float) $ord['net_profit'] ?>">
                Rp <?= number_format((float) $ord['net_profit'], 0, ',', '.') ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
