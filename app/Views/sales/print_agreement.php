<?php

/**
 * @var array<string, mixed> $order
 * @var list<array<string, mixed>> $items
 */
?>
<!DOCTYPE html>
<html lang="<?= esc(current_locale()) ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc(t('sales.print_doc_title')) ?> <?= esc($order['order_number']) ?> | <?= esc(t('brand.short_name')) ?></title>
  <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/pb-erp.css') ?>">
</head>

<body class="pb-print-body">
  <div class="pb-no-print" style="display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 20px;">
    <button type="button" data-print-doc class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('common.print_doc')) ?></button>
    <a href="<?= base_url('sales/orders/show/' . $order['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('common.back')) ?></a>
  </div>

  <header style="border-bottom: 3px solid #0B0B0B; padding-bottom: 14px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
    <div style="display: flex; align-items: center; gap: 12px;">
      <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc(t('brand.logo_alt')) ?>" width="44" height="44" style="border-radius: 8px; background: #0B0B0B; padding: 4px;">
      <div>
        <h1 class="text-xl"><?= esc(t('brand.name')) ?></h1>
        <p class="pb-muted text-xs"><?= esc(t('brand.footer')) ?></p>
      </div>
    </div>
    <div style="text-align: right;">
      <div class="pb-label-upper"><?= esc(t('sales.print_doc_title')) ?></div>
      <div class="pb-mono text-base pb-strong"><?= esc($order['order_number']) ?></div>
    </div>
  </header>

  <main>
    <div class="pb-grid-2" style="margin-bottom: 20px;">
      <div class="pb-card">
        <div class="pb-label-upper" style="margin-bottom: 6px;"><?= esc(t('sales.renter_heading')) ?></div>
        <div class="pb-strong"><?= esc($order['customer_name']) ?></div>
        <div>WhatsApp: <?= esc($order['customer_phone']) ?></div>
        <div><?= esc(t('sales.identity_label')) ?>: <span class="pb-mono"><?= esc($order['identity_number']) ?></span></div>
        <div><?= esc($order['customer_address'] ?: 'Sanur, Bali') ?></div>
      </div>
      <div class="pb-card">
        <div class="pb-label-upper" style="margin-bottom: 6px;"><?= esc(t('sales.schedule_heading')) ?></div>
        <div><?= esc(t('sales.service_type_label')) ?>: <strong><?= esc(status_label((string) $order['service_type'])) ?></strong></div>
        <div><?= esc(t('sales.start_label')) ?>: <?= date('d/m/Y H:i', strtotime((string) $order['start_datetime'])) ?> WITA</div>
        <div><?= esc(t('sales.end_label')) ?>: <?= date('d/m/Y H:i', strtotime((string) $order['end_datetime'])) ?> WITA</div>
        <div><?= esc(t('sales.duration_label')) ?>: <strong><?= (int) $order['duration_hours'] ?> <?= esc(t('common.hours')) ?></strong></div>
      </div>
    </div>

    <div class="pb-table-wrap" style="margin-bottom: 20px;">
      <table class="pb-table">
        <thead>
          <tr>
            <th>#</th>
            <th><?= esc(t('sales.category_label')) ?></th>
            <th><?= esc(t('sales.col_plate')) ?></th>
            <th><?= esc(t('sales.rate_per_hour_label')) ?></th>
            <th><?= esc(t('common.subtotal')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $idx => $it): ?>
            <tr>
              <td><?= $idx + 1 ?></td>
              <td><?= esc($it['category_name']) ?></td>
              <td class="pb-mono"><?= esc($it['police_number'] ?: status_label('PARTNER')) ?></td>
              <td class="pb-price">Rp <?= number_format((float) $it['hourly_rate'], 0, ',', '.') ?></td>
              <td class="pb-price">Rp <?= number_format((float) $it['subtotal'], 0, ',', '.') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div style="display: flex; justify-content: flex-end; margin-bottom: 32px;">
      <div style="width: 300px;" class="pb-kv-list">
        <div class="pb-kv-row"><span><?= esc(t('sales.total_contract_label')) ?></span><span class="pb-price">Rp <?= number_format((float) $order['total_amount'], 0, ',', '.') ?></span></div>
        <div class="pb-kv-row"><span><?= esc(t('sales.dp_received')) ?></span><span class="pb-price">Rp <?= number_format((float) $order['dp_amount'], 0, ',', '.') ?></span></div>
        <div class="pb-kv-row"><strong><?= esc(t('sales.remaining_settlement')) ?></strong><strong class="pb-price">Rp <?= number_format((float) $order['balance_due'], 0, ',', '.') ?></strong></div>
      </div>
    </div>

    <div style="display: flex; justify-content: flex-end; margin-top: 40px;">
      <div style="width: 240px; text-align: center;">
        <div class="text-xs pb-muted" style="margin-bottom: 4px;"><?= esc(t('common.denpasar_date', [date('d/m/Y')])) ?></div>
        <p style="margin-bottom: 56px;"><?= esc(t('common.authorized_sign')) ?><br><strong><?= esc(t('brand.legal_name')) ?></strong></p>
        <strong>( <?= esc(t('sales.ops_officer')) ?> )</strong>
      </div>
    </div>
  </main>
  <script src="<?= asset_url('assets/js/pb-erp.js') ?>" defer></script>
</body>

</html>