<?php

/** @var array<string, mixed> $dispatch */
?>
<!DOCTYPE html>
<html lang="<?= esc(current_locale()) ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($dispatch['dispatch_number']) ?> | <?= esc(t('brand.short_name')) ?></title>
  <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/pb-erp.css') ?>">
</head>

<body class="pb-print-body">
  <div class="pb-no-print" style="display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 20px;">
    <button type="button" data-print-doc class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('common.print_doc')) ?></button>
    <a href="<?= base_url('fleet/dispatches/show/' . $dispatch['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('common.back')) ?></a>
  </div>

  <header style="border-bottom: 3px solid #0B0B0B; padding-bottom: 14px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
    <div style="display: flex; align-items: center; gap: 12px;">
      <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc(t('brand.logo_alt')) ?>" width="44" height="44" style="border-radius: 8px; background: #0B0B0B; padding: 4px;">
      <div>
        <h1 class="text-xl"><?= esc(t('fleet.print_spk_heading')) ?></h1>
        <p class="pb-muted text-xs"><?= esc(t('brand.footer')) ?></p>
      </div>
    </div>
    <div style="text-align: right;">
      <div class="pb-mono text-base pb-strong"><?= esc($dispatch['dispatch_number']) ?></div>
      <div class="pb-muted text-xs"><?= esc(t('dashboard.col_contract')) ?>: <span class="pb-mono"><?= esc($dispatch['order_number']) ?></span></div>
    </div>
  </header>

  <main>
    <div class="pb-card" style="margin-bottom: 24px;">
      <div class="pb-kv-list">
        <div class="pb-kv-row"><span><?= esc(t('sales.renter_heading')) ?></span><strong><?= esc($dispatch['customer_name']) ?> (<?= esc($dispatch['customer_phone']) ?>)</strong></div>
        <div class="pb-kv-row"><span><?= esc(t('fleet.unit_dispatched_label')) ?></span><span><strong class="pb-mono"><?= esc($dispatch['police_number']) ?></strong> · <?= esc($dispatch['brand'] . ' ' . $dispatch['model']) ?></span></div>
        <div class="pb-kv-row"><span><?= esc(t('sales.col_driver')) ?></span><strong><?= esc($dispatch['driver_name'] ?: status_label('SELF_DRIVE')) ?> <?= ! empty($dispatch['sim_number']) ? '(' . esc($dispatch['sim_number']) . ')' : '' ?></strong></div>
        <div class="pb-kv-row"><span><?= esc(t('fleet.col_departure')) ?></span><span><?= date('d/m/Y H:i', strtotime((string) $dispatch['departure_datetime'])) ?> WITA</span></div>
        <div class="pb-kv-row"><span><?= esc(t('sales.col_cash_advance')) ?></span><span class="pb-price">Rp <?= number_format((float) $dispatch['operational_allowance'], 0, ',', '.') ?></span></div>
        <div class="pb-kv-row"><span><?= esc(t('common.notes')) ?></span><span><?= esc($dispatch['notes'] ?: ($dispatch['order_notes'] ?: '-')) ?></span></div>
      </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; text-align: center; margin-top: 40px;">
      <div>
        <p style="margin-bottom: 56px;"><?= esc(t('fleet.garage_officer_sign')) ?>,</p>
        <strong>( ______________________ )</strong>
      </div>
      <div>
        <p style="margin-bottom: 56px;"><?= esc(t('fleet.driver_receiver_sign')) ?>,</p>
        <strong>( <?= esc($dispatch['driver_name'] ?: $dispatch['customer_name']) ?> )</strong>
      </div>
    </div>
  </main>
  <script src="<?= asset_url('assets/js/pb-erp.js') ?>" defer></script>
</body>

</html>