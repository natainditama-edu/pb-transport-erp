<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var string $selectedJournal
 * @var list<array<string, mixed>> $journals
 * @var list<array<string, mixed>> $entries
 */
?>

<?= $this->section('content') ?>

<nav class="pb-subnav" aria-label="<?= esc(t('nav.journals')) ?>">
  <a href="<?= base_url('accounting/journals') ?>" class="pb-chip" aria-current="page"><?= esc(t('accounting.tab_journals')) ?></a>
  <a href="<?= base_url('accounting/coa') ?>" class="pb-chip"><?= esc(t('nav.coa')) ?></a>
  <a href="<?= base_url('accounting/payments') ?>" class="pb-chip"><?= esc(t('nav.payments')) ?></a>
</nav>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('accounting.journals_title')) ?></h1>
  </div>
  <?php if (can('accounting.manage')): ?>
    <div class="pb-page-actions">
      <a href="<?= base_url('accounting/journals/create') ?>" class="pb-btn pb-btn-primary"><?= esc(t('accounting.new_manual_entry')) ?></a>
    </div>
  <?php endif; ?>
</div>

<div class="pb-filter-bar" role="group" aria-label="<?= esc(t('common.filter')) ?>">
  <a href="<?= base_url('accounting/journals') ?>" class="pb-chip <?= $selectedJournal === '' ? 'is-active' : '' ?>"><?= esc(t('accounting.all_journals')) ?></a>
  <?php foreach ($journals as $j): ?>
    <a href="<?= base_url('accounting/journals?journal=' . urlencode((string) $j['journal_code'])) ?>" class="pb-chip <?= $selectedJournal === $j['journal_code'] ? 'is-active' : '' ?>">
      <span class="pb-mono"><?= esc($j['journal_code']) ?></span> · <?= esc(jrn_name($j)) ?>
    </a>
  <?php endforeach; ?>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('accounting.journals_title')) ?>">
  <?php if (empty($entries)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('accounting.empty_entries_title')) ?></h2>
      <p><?= esc(t('accounting.empty_entries_desc')) ?></p>
      <?php if (can('accounting.manage')): ?>
        <a href="<?= base_url('accounting/journals/create') ?>" class="pb-btn pb-btn-primary"><?= esc(t('accounting.new_manual_entry')) ?></a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('accounting.search_entries')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('accounting.col_entry_no')) ?></th>
            <th><?= esc(t('common.date')) ?></th>
            <th><?= esc(t('accounting.col_memo')) ?></th>
            <th><?= esc(t('common.amount')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($entries as $e): ?>
            <tr>
              <td data-sort-value="<?= (int) $e['id'] ?>">
                <a href="<?= base_url('accounting/journals/show/' . $e['id']) ?>" class="pb-mono pb-link-strong"><?= esc($e['entry_number']) ?></a>
              </td>
              <td><?= date('d/m/Y', strtotime((string) $e['entry_date'])) ?></td>
              <td>
                <div><?= esc($e['memo']) ?></div>
                <div class="pb-muted text-xs"><span class="pb-mono"><?= esc($e['journal_code']) ?></span> · <?= esc(jrn_name($e)) ?></div>
              </td>
              <td class="pb-price" data-sort-value="<?= (float) $e['total_debit'] ?>">Rp <?= number_format((float) $e['total_debit'], 0, ',', '.') ?></td>
              <td><span class="pb-badge pb-badge-success"><?= esc(status_label((string) $e['status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
