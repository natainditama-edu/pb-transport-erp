<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $invoice
 * @var list<array<string, mixed>> $items
 */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
      <h1 class="pb-mono"><?= esc($invoice['invoice_number']) ?></h1>
      <span class="pb-badge <?= $invoice['status'] === 'PAID' ? 'pb-badge-success' : 'pb-badge-warning' ?>">
        <?= esc(status_label((string) $invoice['status'])) ?>
      </span>
    </div>
    <p class="pb-page-subtitle">
      <?= esc(t('dashboard.col_contract')) ?>: <a href="<?= base_url('sales/orders/show/' . $invoice['rental_order_id']) ?>" class="pb-mono pb-strong" style="color: var(--pb-text);"><?= esc($invoice['order_number']) ?></a>
      · <?= esc(t('common.date')) ?>: <?= date('d/m/Y', strtotime((string) $invoice['invoice_date'])) ?>
    </p>
  </div>

  <div class="pb-page-actions">
    <?php if ($invoice['status'] !== 'PAID' && can('finance.pay_invoice')): ?>
      <form action="<?= base_url('finance/invoices/pay/' . $invoice['id']) ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="pb-btn pb-btn-success" data-loading-text="<?= esc(t('finance.processing_pay')) ?>"><?= esc(t('finance.confirm_pay_btn')) ?></button>
      </form>
    <?php endif; ?>
    <a href="<?= base_url('finance/invoices/print/' . $invoice['id']) ?>" target="_blank" rel="noopener" class="pb-btn pb-btn-secondary"><?= esc(t('common.print')) ?></a>
    <a href="<?= base_url('finance/invoices') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
  </div>
</div>

<div class="pb-split">
  <section class="pb-card pb-card-elevated" aria-labelledby="inv-items-title">
    <div class="pb-card-head">
      <h2 id="inv-items-title"><?= esc(t('finance.inv_items_title')) ?></h2>
    </div>
    <div class="pb-table-wrap">
      <table class="pb-table">
        <thead>
          <tr>
            <th>#</th>
            <th><?= esc(t('finance.col_description')) ?></th>
            <th><?= esc(t('sales.qty_label')) ?></th>
            <th><?= esc(t('finance.col_unit_price')) ?></th>
            <th><?= esc(t('common.subtotal')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $idx => $it): ?>
            <tr>
              <td><?= $idx + 1 ?></td>
              <td class="pb-strong"><?= esc($it['item_description']) ?></td>
              <td><?= (int) $it['qty'] ?></td>
              <td class="pb-price">Rp <?= number_format((float) $it['unit_price'], 0, ',', '.') ?></td>
              <td class="pb-price">Rp <?= number_format((float) $it['subtotal'], 0, ',', '.') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <aside class="pb-card pb-card-surface" aria-labelledby="ar-box-title">
    <div class="pb-card-head">
      <h2 id="ar-box-title"><?= esc(t('finance.ar_ledger_title')) ?></h2>
    </div>
    <div class="pb-kv-list">
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('sales.col_customer')) ?></span><strong><?= esc($invoice['customer_name']) ?></strong></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('finance.col_due_date')) ?></span><span><?= date('d/m/Y', strtotime((string) $invoice['due_date'])) ?></span></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('finance.col_grand_total')) ?></span><span class="pb-price">Rp <?= number_format((float) $invoice['grand_total'], 0, ',', '.') ?></span></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('finance.cash_received_label')) ?></span><span class="pb-price" style="color: var(--pb-success);">Rp <?= number_format((float) $invoice['paid_amount'], 0, ',', '.') ?></span></div>
      <div class="pb-kv-row">
        <span class="pb-strong"><?= esc(t('finance.col_ar_balance')) ?></span>
        <span class="pb-price text-lg" style="color: <?= (float) $invoice['balance_due'] > 0 ? 'var(--pb-error)' : 'var(--pb-success)' ?>;">
          Rp <?= number_format((float) $invoice['balance_due'], 0, ',', '.') ?>
        </span>
      </div>
      <div class="pb-kv-row">
        <span class="pb-muted"><?= esc(t('finance.ar_status_label')) ?></span>
        <span class="pb-badge <?= ($invoice['ar_status'] ?? '') === 'PAID' ? 'pb-badge-success' : 'pb-badge-warning' ?>">
          <?= esc(status_label((string) ($invoice['ar_status'] ?? 'UNPAID'))) ?>
        </span>
      </div>
    </div>
  </aside>
</div>

<?= $this->endSection() ?>