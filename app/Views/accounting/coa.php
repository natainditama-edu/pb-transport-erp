<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var list<array<string, mixed>> $trialBalance
 * @var int|string $selectedAccountId
 * @var list<array<string, mixed>> $ledgerLines
 */
?>

<?= $this->section('content') ?>

<nav class="pb-subnav" aria-label="<?= esc(t('nav.journals')) ?>">
  <a href="<?= base_url('accounting/journals') ?>" class="pb-chip"><?= esc(t('accounting.tab_journals')) ?></a>
  <a href="<?= base_url('accounting/coa') ?>" class="pb-chip" aria-current="page"><?= esc(t('nav.coa')) ?></a>
  <a href="<?= base_url('accounting/payments') ?>" class="pb-chip"><?= esc(t('nav.payments')) ?></a>
</nav>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('accounting.coa_title')) ?></h1>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('accounting/reports') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('nav.reports')) ?></a>
  </div>
</div>

<section class="pb-card pb-card-elevated" style="margin-bottom: 1.25rem;" aria-label="<?= esc(t('accounting.coa_title')) ?>">
  <div class="pb-table-wrap">
    <table class="pb-table">
      <thead>
        <tr>
          <th><?= esc(t('accounting.col_code')) ?></th>
          <th><?= esc(t('accounting.col_account_name')) ?></th>
          <th><?= esc(t('accounting.col_type')) ?></th>
          <th><?= esc(t('accounting.col_debit')) ?></th>
          <th><?= esc(t('accounting.col_credit')) ?></th>
          <th><?= esc(t('accounting.col_ending_bal')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($trialBalance as $acc): ?>
          <tr>
            <td>
              <a href="<?= base_url('accounting/coa?account_id=' . (int) $acc['account_id']) ?>" class="pb-mono pb-link-strong"><?= esc($acc['account_code']) ?></a>
            </td>
            <td class="pb-strong"><?= esc(acct_name($acc)) ?></td>
            <td><span class="pb-badge"><?= esc(status_label((string) $acc['account_type'])) ?></span></td>
            <td class="pb-price">Rp <?= number_format((float) $acc['total_debit'], 0, ',', '.') ?></td>
            <td class="pb-price">Rp <?= number_format((float) $acc['total_credit'], 0, ',', '.') ?></td>
            <td class="pb-price">Rp <?= number_format((float) $acc['ending_balance'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="pb-card" aria-labelledby="gl-heading">
  <div class="pb-card-head">
    <div>
      <h2 id="gl-heading"><?= esc(t('accounting.ledger_filter_title')) ?></h2>
      <p class="pb-muted text-xs"><?= esc(t('accounting.select_account_filter')) ?></p>
    </div>
    <?php if ($selectedAccountId > 0): ?>
      <a href="<?= base_url('accounting/coa') ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('common.all')) ?></a>
    <?php endif; ?>
  </div>

  <div class="pb-table-wrap">
    <table class="pb-table" data-pb-table>
      <thead>
        <tr>
          <th><?= esc(t('common.date')) ?></th>
          <th><?= esc(t('accounting.col_entry_no')) ?></th>
          <th><?= esc(t('accounting.col_account')) ?></th>
          <th><?= esc(t('accounting.col_line_desc')) ?></th>
          <th><?= esc(t('accounting.col_debit')) ?></th>
          <th><?= esc(t('accounting.col_credit')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($ledgerLines as $ln): ?>
          <tr>
            <td><?= date('d/m/Y', strtotime((string) $ln['entry_date'])) ?></td>
            <td><a href="<?= base_url('accounting/journals/show/' . $ln['journal_entry_id']) ?>" class="pb-mono pb-link-strong"><?= esc($ln['entry_number']) ?></a></td>
            <td><span class="pb-mono"><?= esc($ln['account_code']) ?></span> · <?= esc(acct_name($ln)) ?></td>
            <td>
              <div><?= esc($ln['line_description']) ?></div>
              <?php if (! empty($ln['partner_label'])): ?>
                <div class="pb-muted text-xs"><?= esc($ln['partner_label']) ?></div>
              <?php endif; ?>
            </td>
            <td class="pb-price"><?= (float) $ln['debit'] > 0 ? 'Rp ' . number_format((float) $ln['debit'], 0, ',', '.') : '-' ?></td>
            <td class="pb-price"><?= (float) $ln['credit'] > 0 ? 'Rp ' . number_format((float) $ln['credit'], 0, ',', '.') : '-' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?= $this->endSection() ?>
