<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $entry
 * @var list<array<string, mixed>> $items
 */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
      <h1 class="pb-mono text-2xl"><?= esc($entry['entry_number']) ?></h1>
      <span class="pb-badge pb-mono"><?= esc($entry['journal_code']) ?></span>
      <span class="pb-badge pb-badge-success"><?= esc(status_label((string) $entry['status'])) ?></span>
    </div>
    <p class="pb-page-subtitle">
      <?= esc(jrn_name($entry)) ?> · <?= date('d/m/Y', strtotime((string) $entry['entry_date'])) ?> · <?= esc($entry['memo']) ?>
    </p>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('accounting/journals') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
  </div>
</div>

<?php
$refType = (string) ($entry['reference_type'] ?? '');
$refId   = (int) ($entry['reference_id'] ?? 0);
$refUrl  = match ($refType) {
  'RENTAL_ORDER', 'RENTAL_ORDER_CANCELLATION' => can('sales.view') ? 'sales/orders/show/' . $refId : null,
  'TRIP_DISPATCH'   => can('fleet.view') ? 'fleet/dispatches/show/' . $refId : null,
  'PARTNER_PO'      => can('procurement.view') ? 'procurement/orders/show/' . $refId : null,
  'INVOICE'         => can('finance.view') ? 'finance/invoices/show/' . $refId : null,
  'PARTNER_PAYABLE' => can('finance.view') ? 'finance/payables' : null,
  'MAINTENANCE'     => can('fleet.view') ? 'fleet/maintenance' : null,
  default           => null,
};
?>
<section class="pb-card" style="margin-bottom:1rem;" aria-labelledby="je-info-heading">
  <div class="pb-card-head">
    <h2 id="je-info-heading"><?= esc(t('accounting.entry_info_title')) ?></h2>
  </div>
  <dl class="pb-detail-list">
    <dt><?= esc(t('accounting.source_doc')) ?></dt>
    <dd>
      <?php if ($refType === ''): ?>
        -
      <?php else: ?>
        <?= esc(t('accounting.ref_' . $refType)) ?>
        <?php if ($refUrl !== null && $refId > 0): ?>
          · <a href="<?= base_url($refUrl) ?>" class="pb-mono">#<?= $refId ?></a>
        <?php endif; ?>
      <?php endif; ?>
    </dd>
    <dt><?= esc(t('accounting.posted_by')) ?></dt>
    <dd><?= esc($entry['poster_name'] ?: t('accounting.posted_by_system')) ?></dd>
    <dt><?= esc(t('accounting.posted_at')) ?></dt>
    <dd><?= ! empty($entry['posted_at']) ? date('d/m/Y H:i', strtotime((string) $entry['posted_at'])) : '-' ?></dd>
  </dl>
</section>

<section class="pb-card pb-card-elevated" aria-labelledby="ji-heading">
  <div class="pb-card-head">
    <h2 id="ji-heading"><?= esc(t('accounting.journal_items_title')) ?></h2>
  </div>
  <div class="pb-table-wrap">
    <table class="pb-table">
      <thead>
        <tr>
          <th><?= esc(t('accounting.col_account')) ?></th>
          <th><?= esc(t('accounting.col_partner')) ?></th>
          <th><?= esc(t('accounting.col_line_desc')) ?></th>
          <th><?= esc(t('accounting.col_debit')) ?></th>
          <th><?= esc(t('accounting.col_credit')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td>
              <span class="pb-mono pb-strong"><?= esc($it['account_code']) ?></span>
              <span> · <?= esc(acct_name($it)) ?></span>
            </td>
            <td><?= esc($it['partner_label'] ?: '-') ?></td>
            <td><?= esc($it['line_description']) ?></td>
            <td class="pb-price"><?= (float) $it['debit'] > 0 ? 'Rp ' . number_format((float) $it['debit'], 0, ',', '.') : '-' ?></td>
            <td class="pb-price"><?= (float) $it['credit'] > 0 ? 'Rp ' . number_format((float) $it['credit'], 0, ',', '.') : '-' ?></td>
          </tr>
        <?php endforeach; ?>
        <tr style="background: var(--pb-surface);">
          <td colspan="3" class="pb-strong"><?= esc(t('common.total')) ?></td>
          <td class="pb-price pb-text-success">Rp <?= number_format((float) $entry['total_debit'], 0, ',', '.') ?></td>
          <td class="pb-price pb-text-success">Rp <?= number_format((float) $entry['total_credit'], 0, ',', '.') ?></td>
        </tr>
      </tbody>
    </table>
  </div>
</section>

<?= $this->endSection() ?>