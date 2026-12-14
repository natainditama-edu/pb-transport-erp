<?php

/**
 * @var array<string, mixed> $invoice
 * @var list<array<string, mixed>> $items
 * @var string $signerName
 */
?>
<!DOCTYPE html>
<html lang="<?= esc(current_locale()) ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($invoice['invoice_number']) ?> | <?= esc(t('brand.short_name')) ?></title>
  <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/pb-erp.css') ?>">
</head>

<body class="pb-print-body">
  <div class="pb-no-print" style="display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 20px;">
    <button type="button" data-print-doc class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('common.print_doc')) ?></button>
    <a href="<?= base_url('finance/invoices/show/' . $invoice['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('common.back')) ?></a>
  </div>

  <header style="border-bottom: 3px solid #0B0B0B; padding-bottom: 14px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
    <div style="display: flex; align-items: center; gap: 12px;">
      <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc(t('brand.logo_alt')) ?>" width="44" height="44" style="border-radius: 8px; background: #0B0B0B; padding: 4px;">
      <div>
        <h1 class="text-xl"><?= esc(t('finance.print_inv_heading')) ?></h1>
        <p class="pb-muted text-xs"><?= esc(t('brand.footer')) ?></p>
      </div>
    </div>
    <div style="text-align: right;">
      <div class="pb-mono text-base pb-strong"><?= esc($invoice['invoice_number']) ?></div>
      <div class="pb-muted text-xs"><?= esc(t('common.status')) ?>: <strong><?= esc(status_label((string) $invoice['status'])) ?></strong></div>
    </div>
  </header>

  <main>
    <div class="pb-grid-2" style="margin-bottom: 20px;">
      <div class="pb-card">
        <div class="pb-label-upper" style="margin-bottom: 6px;"><?= esc(t('finance.billed_to')) ?></div>
        <div class="pb-strong"><?= esc($invoice['customer_name']) ?></div>
        <div>WhatsApp: <?= esc($invoice['customer_phone']) ?></div>
        <div><?= esc($invoice['customer_address'] ?: 'Sanur, Bali') ?></div>
      </div>
      <div class="pb-card">
        <div class="pb-label-upper" style="margin-bottom: 6px;"><?= esc(t('finance.doc_details')) ?></div>
        <div><?= esc(t('sales.col_contract_no')) ?>: <span class="pb-mono"><?= esc($invoice['order_number']) ?></span></div>
        <div><?= esc(t('common.date')) ?>: <?= date('d/m/Y', strtotime((string) $invoice['invoice_date'])) ?></div>
        <div><?= esc(t('finance.col_due_date')) ?>: <?= date('d/m/Y', strtotime((string) $invoice['due_date'])) ?></div>
      </div>
    </div>

    <div class="pb-table-wrap" style="margin-bottom: 20px;">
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
              <td><?= esc($it['item_description']) ?></td>
              <td><?= (int) $it['qty'] ?></td>
              <td class="pb-price">Rp <?= number_format((float) $it['unit_price'], 0, ',', '.') ?></td>
              <td class="pb-price">Rp <?= number_format((float) $it['subtotal'], 0, ',', '.') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div style="display: flex; justify-content: flex-end; margin-bottom: 32px;">
      <div style="width: 300px;" class="pb-kv-list">
        <div class="pb-kv-row"><span><?= esc(t('finance.col_grand_total')) ?></span><span class="pb-price">Rp <?= number_format((float) $invoice['grand_total'], 0, ',', '.') ?></span></div>
        <div class="pb-kv-row"><span><?= esc(t('finance.cash_received_label')) ?></span><span class="pb-price">Rp <?= number_format((float) $invoice['paid_amount'], 0, ',', '.') ?></span></div>
        <div class="pb-kv-row"><strong><?= esc(t('finance.col_ar_balance')) ?></strong><strong class="pb-price">Rp <?= number_format((float) $invoice['balance_due'], 0, ',', '.') ?></strong></div>
      </div>
    </div>

    <div style="display: flex; justify-content: flex-end; margin-top: 40px;">
      <div style="width: 240px; text-align: center;">
        <div class="text-xs pb-muted" style="margin-bottom: 4px;"><?= esc(t('common.denpasar_date', [date('d/m/Y', strtotime((string) $invoice['invoice_date']))])) ?></div>
        <p style="margin-bottom: 56px;"><?= esc(t('common.authorized_sign')) ?><br><strong><?= esc(t('brand.legal_name')) ?></strong></p>
        <strong>( <?= esc($signerName ?? t('finance.finance_officer_sign')) ?> )</strong>
        <div class="text-xs pb-muted" style="margin-top: 2px;"><?= esc(t('finance.finance_officer_sign')) ?></div>
      </div>
    </div>
  </main>
  <script src="<?= asset_url('assets/js/pb-erp.js') ?>" defer></script>
</body>

</html>