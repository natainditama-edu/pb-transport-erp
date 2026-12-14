<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('accounting.payments_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('accounting.payments_sub')) ?></p>
  </div>
</div>

<div class="pb-filter-bar" role="group" aria-label="<?= esc(t('common.filter')) ?>">
  <a href="<?= base_url('accounting/payments') ?>" class="pb-chip <?= $selectedType === '' ? 'is-active' : '' ?>"><?= esc(t('common.all')) ?></a>
  <a href="<?= base_url('accounting/payments?type=INBOUND') ?>" class="pb-chip <?= $selectedType === 'INBOUND' ? 'is-active' : '' ?>"><?= esc(status_label('INBOUND')) ?></a>
  <a href="<?= base_url('accounting/payments?type=OUTBOUND') ?>" class="pb-chip <?= $selectedType === 'OUTBOUND' ? 'is-active' : '' ?>"><?= esc(status_label('OUTBOUND')) ?></a>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('accounting.payments_title')) ?>">
  <div class="pb-table-wrap">
    <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('accounting.search_payments')) ?>">
      <thead>
        <tr>
          <th><?= esc(t('accounting.col_payment_no')) ?></th>
          <th><?= esc(t('common.date')) ?></th>
          <th><?= esc(t('accounting.col_direction')) ?></th>
          <th><?= esc(t('accounting.col_partner')) ?></th>
          <th><?= esc(t('accounting.col_method')) ?></th>
          <th><?= esc(t('accounting.col_reference')) ?></th>
          <th><?= esc(t('common.amount')) ?></th>
          <th><?= esc(t('accounting.col_entry_no')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td class="pb-mono pb-strong" data-sort-value="<?= (int) $p['id'] ?>"><?= esc($p['payment_number']) ?></td>
            <td><?= date('d/m/Y', strtotime((string) $p['payment_date'])) ?></td>
            <td>
              <span class="pb-badge <?= $p['payment_type'] === 'INBOUND' ? 'pb-badge-success' : 'pb-badge-warning' ?>">
                <?= esc(status_label((string) $p['payment_type'])) ?>
              </span>
            </td>
            <td class="pb-strong"><?= esc($p['partner_name']) ?></td>
            <td><?= esc(status_label((string) $p['payment_method'])) ?></td>
            <td class="pb-mono"><?= esc($p['payment_reference'] ?: '-') ?></td>
            <td class="pb-price" data-sort-value="<?= (float) $p['amount'] ?>">Rp <?= number_format((float) $p['amount'], 0, ',', '.') ?></td>
            <td>
              <?php if (! empty($p['journal_entry_id'])): ?>
                <a href="<?= base_url('accounting/journals/show/' . $p['journal_entry_id']) ?>" class="pb-mono pb-link-strong"><?= esc($p['entry_number']) ?></a>
              <?php else: ?>
                <span class="pb-muted">-</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?= $this->endSection() ?>
