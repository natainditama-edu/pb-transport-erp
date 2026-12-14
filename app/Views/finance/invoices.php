<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('finance.inv_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('finance.inv_sub')) ?></p>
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
            <th><?= esc(t('dashboard.col_contract')) ?></th>
            <th><?= esc(t('sales.col_customer')) ?></th>
            <th><?= esc(t('finance.col_due_date')) ?></th>
            <th><?= esc(t('finance.col_grand_total')) ?></th>
            <th><?= esc(t('finance.col_ar_balance')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
            <th data-nosort><?= esc(t('common.actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($invoices as $inv): ?>
            <tr>
              <td data-sort-value="<?= (int) $inv['id'] ?>">
                <a href="<?= base_url('finance/invoices/show/' . $inv['id']) ?>" class="pb-mono pb-strong" style="color: var(--pb-text);">
                  <?= esc($inv['invoice_number']) ?>
                </a>
              </td>
              <td>
                <a href="<?= base_url('sales/orders/show/' . $inv['rental_order_id']) ?>" class="pb-mono" style="color: var(--pb-text-secondary);">
                  <?= esc($inv['order_number']) ?>
                </a>
              </td>
              <td>
                <div class="pb-strong"><?= esc($inv['customer_name']) ?></div>
                <div class="pb-muted text-xs"><?= esc($inv['customer_phone']) ?></div>
              </td>
              <td><?= date('d/m/Y', strtotime((string) $inv['due_date'])) ?></td>
              <td class="pb-price" data-sort-value="<?= (float) $inv['grand_total'] ?>">Rp <?= number_format((float) $inv['grand_total'], 0, ',', '.') ?></td>
              <td class="pb-price" data-sort-value="<?= (float) $inv['balance_due'] ?>" style="color: <?= (float) $inv['balance_due'] > 0 ? 'var(--pb-error)' : 'var(--pb-success)' ?>;">
                Rp <?= number_format((float) $inv['balance_due'], 0, ',', '.') ?>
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
