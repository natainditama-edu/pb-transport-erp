<?= $this->extend('layouts/main') ?>
<?php
/** @var list<array<string, mixed>> $payables */
?>

<?= $this->section('content') ?>

<nav class="pb-subnav" aria-label="<?= esc(t('nav.invoices')) ?>">
  <a href="<?= base_url('finance/invoices') ?>" class="pb-chip"><?= esc(t('nav.invoices')) ?></a>
  <a href="<?= base_url('finance/payables') ?>" class="pb-chip" aria-current="page"><?= esc(t('nav.payables')) ?></a>
</nav>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('finance.payables_title')) ?></h1>
  </div>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('finance.payables_title')) ?>">
  <?php if (empty($payables)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('finance.empty_ap_title')) ?></h2>
      <p><?= esc(t('finance.empty_ap_desc')) ?></p>
      <?php if (can('procurement.view')): ?>
        <a href="<?= base_url('procurement/orders') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('nav.procurement')) ?></a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('procurement.search_po')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('procurement.col_po_no')) ?></th>
            <th><?= esc(t('procurement.col_vendor')) ?></th>
            <th><?= esc(t('procurement.dest_account')) ?></th>
            <th><?= esc(t('procurement.col_partner_cost')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
            <th data-nosort><?= esc(t('finance.col_settlement')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payables as $p): ?>
            <tr>
              <td data-sort-value="<?= (int) $p['id'] ?>">
                <a href="<?= base_url('procurement/orders/show/' . $p['partner_po_id']) ?>" class="pb-mono pb-strong" style="color: var(--pb-text);">
                  <?= esc($p['po_number']) ?>
                </a>
                <div class="pb-muted pb-mono text-xs"><?= esc($p['order_number']) ?></div>
              </td>
              <td>
                <div class="pb-strong"><?= esc($p['vendor_name']) ?></div>
              </td>
              <td>
                <div class="pb-mono pb-strong"><?= esc($p['bank_name'] . ' ' . $p['bank_account_number']) ?></div>
                <div class="pb-muted text-xs"><?= esc($p['bank_account_name']) ?></div>
              </td>
              <td class="pb-price" data-sort-value="<?= (float) $p['amount_payable'] ?>">
                Rp <?= number_format((float) $p['amount_payable'], 0, ',', '.') ?>
              </td>
              <td>
                <span class="pb-badge <?= $p['status'] === 'Settled' ? 'pb-badge-success' : 'pb-badge-warning' ?>">
                  <?= esc(status_label((string) $p['status'])) ?>
                </span>
              </td>
              <td>
                <?php if ($p['status'] === 'Recorded' && can('finance.settle_payable')): ?>
                  <form action="<?= base_url('finance/payables/settle/' . $p['id']) ?>" method="post" style="display: flex; gap: 6px; align-items: center;">
                    <?= csrf_field() ?>
                    <label for="ref-ap-<?= (int) $p['id'] ?>" class="sr-only"><?= esc(t('finance.transfer_ref_ph') . ' ' . $p['vendor_name']) ?></label>
                    <input
                      type="text"
                      id="ref-ap-<?= (int) $p['id'] ?>"
                      name="transfer_ref"
                      class="pb-input pb-mono"
                      style="width: 148px;"
                      value="TRF-<?= date('mdHi') ?>"
                      placeholder="<?= esc(t('finance.transfer_ref_ph')) ?>"
                    >
                    <button type="submit" class="pb-btn pb-btn-success pb-btn-sm"><?= esc(t('finance.settle_partner_btn')) ?></button>
                  </form>
                <?php elseif ($p['status'] === 'Recorded'): ?>
                  <span class="pb-muted text-xs"><?= esc(t('common.waiting_cashier')) ?></span>
                <?php else: ?>
                  <span class="pb-mono pb-muted text-xs"><?= esc($p['payment_proof_url'] ?: t('common.paid_full')) ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
