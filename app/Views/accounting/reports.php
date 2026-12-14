<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, list<array<string, mixed>>> $grouped
 * @var array<string, float> $totals
 * @var float $netIncome
 * @var float $totalLiabAndEquity
 */
?>

<?= $this->section('content') ?>

<?php if (can('finance.profit')): ?>
  <nav class="pb-subnav" aria-label="<?= esc(t('nav.reports')) ?>">
    <a href="<?= base_url('accounting/reports') ?>" class="pb-chip" aria-current="page"><?= esc(t('nav.reports')) ?></a>
    <a href="<?= base_url('finance/profit') ?>" class="pb-chip"><?= esc(t('nav.profit')) ?></a>
  </nav>
<?php endif; ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('accounting.reports_title')) ?></h1>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('accounting/coa') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('nav.coa')) ?></a>
  </div>
</div>

<div class="pb-grid-2">
  <section class="pb-card pb-card-elevated" aria-labelledby="pnl-heading">
    <div class="pb-card-head">
      <h2 id="pnl-heading"><?= esc(t('accounting.pnl_title')) ?></h2>
    </div>

    <div class="pb-label-upper" style="margin-bottom: 0.5rem;"><?= esc(status_label('REVENUE')) ?></div>
    <div class="pb-kv-list" style="margin-bottom: 1rem;">
      <?php foreach ($grouped['REVENUE'] as $row): ?>
        <div class="pb-kv-row">
          <span><span class="pb-mono"><?= esc($row['account_code']) ?></span> · <?= esc(acct_name($row)) ?></span>
          <span class="pb-price">Rp <?= number_format((float) $row['ending_balance'], 0, ',', '.') ?></span>
        </div>
      <?php endforeach; ?>
      <div class="pb-kv-row">
        <strong><?= esc(t('accounting.total_revenue')) ?></strong>
        <strong class="pb-price">Rp <?= number_format((float) $totals['REVENUE'], 0, ',', '.') ?></strong>
      </div>
    </div>

    <div class="pb-label-upper" style="margin-bottom: 0.5rem;"><?= esc(status_label('EXPENSE')) ?></div>
    <div class="pb-kv-list" style="margin-bottom: 1rem;">
      <?php foreach ($grouped['EXPENSE'] as $row): ?>
        <div class="pb-kv-row">
          <span><span class="pb-mono"><?= esc($row['account_code']) ?></span> · <?= esc(acct_name($row)) ?></span>
          <span class="pb-price">Rp <?= number_format((float) $row['ending_balance'], 0, ',', '.') ?></span>
        </div>
      <?php endforeach; ?>
      <div class="pb-kv-row">
        <strong><?= esc(t('accounting.total_expense')) ?></strong>
        <strong class="pb-price pb-text-error">Rp <?= number_format((float) $totals['EXPENSE'], 0, ',', '.') ?></strong>
      </div>
    </div>

    <div class="pb-alert <?= $netIncome >= 0 ? 'pb-alert-success' : 'pb-alert-error' ?>" style="margin-bottom: 0;">
      <strong><?= esc(t('accounting.net_income')) ?></strong>
      <strong class="pb-price text-base">Rp <?= number_format((float) $netIncome, 0, ',', '.') ?></strong>
    </div>
  </section>

  <section class="pb-card pb-card-elevated" aria-labelledby="bs-heading">
    <div class="pb-card-head">
      <h2 id="bs-heading"><?= esc(t('accounting.bs_title')) ?></h2>
    </div>

    <div class="pb-label-upper" style="margin-bottom: 0.5rem;"><?= esc(status_label('ASSET')) ?></div>
    <div class="pb-kv-list" style="margin-bottom: 1rem;">
      <?php foreach ($grouped['ASSET'] as $row): ?>
        <div class="pb-kv-row">
          <span><span class="pb-mono"><?= esc($row['account_code']) ?></span> · <?= esc(acct_name($row)) ?></span>
          <span class="pb-price">Rp <?= number_format((float) $row['ending_balance'], 0, ',', '.') ?></span>
        </div>
      <?php endforeach; ?>
      <div class="pb-kv-row">
        <strong><?= esc(t('accounting.total_assets')) ?></strong>
        <strong class="pb-price">Rp <?= number_format((float) $totals['ASSET'], 0, ',', '.') ?></strong>
      </div>
    </div>

    <div class="pb-label-upper" style="margin-bottom: 0.5rem;"><?= esc(status_label('LIABILITY')) ?></div>
    <div class="pb-kv-list" style="margin-bottom: 1rem;">
      <?php foreach ($grouped['LIABILITY'] as $row): ?>
        <div class="pb-kv-row">
          <span><span class="pb-mono"><?= esc($row['account_code']) ?></span> · <?= esc(acct_name($row)) ?></span>
          <span class="pb-price">Rp <?= number_format((float) $row['ending_balance'], 0, ',', '.') ?></span>
        </div>
      <?php endforeach; ?>
      <div class="pb-kv-row">
        <strong><?= esc(t('accounting.total_liabilities')) ?></strong>
        <strong class="pb-price">Rp <?= number_format((float) $totals['LIABILITY'], 0, ',', '.') ?></strong>
      </div>
    </div>

    <div class="pb-label-upper" style="margin-bottom: 0.5rem;"><?= esc(status_label('EQUITY')) ?></div>
    <div class="pb-kv-list" style="margin-bottom: 1rem;">
      <?php foreach ($grouped['EQUITY'] as $row): ?>
        <div class="pb-kv-row">
          <span><span class="pb-mono"><?= esc($row['account_code']) ?></span> · <?= esc(acct_name($row)) ?></span>
          <span class="pb-price">Rp <?= number_format((float) $row['ending_balance'], 0, ',', '.') ?></span>
        </div>
      <?php endforeach; ?>
      <div class="pb-kv-row">
        <span><?= esc(t('accounting.net_income')) ?></span>
        <span class="pb-price">Rp <?= number_format((float) $netIncome, 0, ',', '.') ?></span>
      </div>
    </div>

    <div class="pb-alert pb-alert-success" style="margin-bottom: 0;">
      <strong><?= esc(t('accounting.total_liab_equity')) ?></strong>
      <strong class="pb-price text-base">Rp <?= number_format((float) $totalLiabAndEquity, 0, ',', '.') ?></strong>
    </div>
  </section>
</div>

<?= $this->endSection() ?>
