<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var list<array<string, mixed>> $readyForInvoice
 * @var list<array<string, mixed>> $invoices
 */
?>

<?= $this->section('content') ?>

<nav class="pb-subnav" aria-label="<?= esc(t('nav.invoices')) ?>">
  <a href="<?= base_url('finance/invoices') ?>" class="pb-chip" aria-current="page"><?= esc(t('nav.invoices')) ?></a>
  <a href="<?= base_url('finance/payables') ?>" class="pb-chip"><?= esc(t('nav.payables')) ?></a>
</nav>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('finance.inv_title')) ?></h1>
  </div>
</div>

<?php if (! empty($readyForInvoice) && can('finance.invoice')): ?>
  <section class="pb-card pb-card-surface" style="margin-bottom: 20px;" aria-labelledby="ready-inv-title">
    <div class="pb-card-head">
      <h2 id="ready-inv-title"><?= esc(t('finance.ready_inv_heading', [count($readyForInvoice)])) ?></h2>
    </div>
    <div style="display: flex; flex-wrap: wrap; gap: 8px;">
      <?php foreach ($readyForInvoice as $ro): ?>
        <a href="<?= base_url('finance/invoices/create/' . $ro['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm">
          <span class="pb-mono"><?= esc($ro['order_number']) ?></span> · <?= esc($ro['customer_name']) ?> (<?= esc(t('dashboard.act_create_invoice')) ?>)
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('finance.inv_title')) ?>">
  <?php if (empty($invoices)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('finance.empty_inv_title')) ?></h2>
      <p><?= esc(t('finance.empty_inv_desc')) ?></p>
      <?php if (can('sales.view')): ?>
        <a href="<?= base_url('sales/orders') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('dashboard.all_orders')) ?></a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('finance.search_inv')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('finance.col_inv_no')) ?></th>
            <th><?= esc(t('sales.col_customer')) ?></th>
            <th><?= esc(t('finance.col_due_date')) ?></th>
            <th><?= esc(t('sales.col_value_balance')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
            <th data-nosort><?= esc(t('common.actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($invoices as $inv): ?>
            <tr>
              <td data-sort-value="<?= (int) $inv['id'] ?>">
                <a href="<?= base_url('finance/invoices/show/' . (int) $inv['id']) ?>" class="pb-mono pb-link-strong"><?= esc($inv['invoice_number']) ?></a>
                <div class="text-xs">
                  <a href="<?= base_url('sales/orders/show/' . (int) $inv['rental_order_id']) ?>" class="pb-mono pb-muted"><?= esc($inv['order_number']) ?></a>
                </div>
              </td>
              <td>
                <div class="pb-strong"><?= esc($inv['customer_name']) ?></div>
              </td>
              <td><?= date('d/m/Y', strtotime((string) $inv['due_date'])) ?></td>
              <td data-sort-value="<?= (float) $inv['balance_due'] ?>">
                <div class="pb-price">Rp <?= number_format((float) $inv['grand_total'], 0, ',', '.') ?></div>
                <?php if ((float) $inv['balance_due'] > 0): ?>
                  <div class="text-xs pb-text-error"><?= esc(t('common.remaining')) ?> Rp <?= number_format((float) $inv['balance_due'], 0, ',', '.') ?></div>
                <?php else: ?>
                  <div class="text-xs pb-text-success pb-strong"><?= esc(t('common.paid_full')) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <span class="pb-badge <?= $inv['status'] === 'Paid' ? 'pb-badge-success' : 'pb-badge-warning' ?>">
                  <?= esc(status_label((string) $inv['status'])) ?>
                </span>
              </td>
              <td>
                <div style="display: flex; gap: 6px;">
                  <a href="<?= base_url('finance/invoices/show/' . $inv['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('common.detail')) ?></a>
                  <a href="<?= base_url('finance/invoices/print/' . $inv['id']) ?>" target="_blank" rel="noopener" class="pb-btn pb-btn-secondary pb-btn-sm" aria-label="<?= esc(t('common.print') . ' ' . $inv['invoice_number']) ?>"><?= esc(t('common.print')) ?></a>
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
