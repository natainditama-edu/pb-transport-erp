<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $po
 * @var list<array<string, mixed>> $items
 * @var array<string, mixed>|null $payable
 */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
      <h1 class="pb-mono text-2xl"><?= esc($po['po_number']) ?></h1>
      <span class="pb-badge <?= in_array($po['status'], ['UnitReceived', 'Closed'], true) ? 'pb-badge-success' : 'pb-badge-warning' ?>">
        <?= esc(status_label((string) $po['status'])) ?>
      </span>
    </div>
    <p class="pb-page-subtitle">
      <?= esc(t('procurement.ref_contract')) ?>
      <a href="<?= base_url('sales/orders/show/' . $po['rental_order_id']) ?>" class="pb-mono pb-link-strong"><?= esc($po['order_number']) ?></a>
      · <?= esc(t('procurement.po_date_label')) ?> <?= date('d/m/Y', strtotime((string) $po['po_date'])) ?>
    </p>
  </div>

  <div class="pb-page-actions">
    <?php if ($po['status'] === 'Draft' && can('procurement.approve')): ?>
      <form action="<?= base_url('procurement/orders/approve/' . $po['id']) ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('procurement.approve_btn')) ?></button>
      </form>
    <?php endif; ?>
    <a href="<?= base_url('procurement/orders') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
  </div>
</div>

<div class="pb-split">
  <div class="pb-stack">
    <section class="pb-card pb-card-elevated" aria-labelledby="po-items-title">
      <div class="pb-card-head">
        <h2 id="po-items-title"><?= esc(t('procurement.items_title')) ?></h2>
      </div>
      <div class="pb-table-wrap">
        <table class="pb-table">
          <thead>
            <tr>
              <th><?= esc(t('sales.category_label')) ?></th>
              <th><?= esc(t('sales.qty_label')) ?></th>
              <th><?= esc(t('procurement.col_cost_rate')) ?></th>
              <th><?= esc(t('procurement.col_partner_plate')) ?></th>
              <th><?= esc(t('common.subtotal')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td class="pb-strong"><?= esc($it['category_name']) ?></td>
                <td><?= (int) $it['requested_qty'] ?> <?= esc(t('common.units')) ?></td>
                <td class="pb-price">Rp <?= number_format((float) $it['cost_rate'], 0, ',', '.') ?></td>
                <td>
                  <?php if (! empty($it['received_police_number'])): ?>
                    <span class="pb-plate"><?= esc($it['received_police_number']) ?></span>
                  <?php else: ?>
                    <span class="pb-badge pb-badge-warning"><?= esc(t('procurement.not_received_yet')) ?></span>
                  <?php endif; ?>
                </td>
                <td class="pb-price">Rp <?= number_format((float) $it['subtotal'], 0, ',', '.') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <?php if (in_array($po['status'], ['Draft', 'Approved'], true) && can('procurement.receive')): ?>
      <section class="pb-card" aria-labelledby="receive-unit-title">
        <div class="pb-card-head">
          <h2 id="receive-unit-title"><?= esc(t('procurement.receive_section')) ?></h2>
        </div>
        <form action="<?= base_url('procurement/orders/receive/' . $po['id']) ?>" method="post" class="pb-form-grid">
          <?= csrf_field() ?>
          <div class="pb-form-grid pb-form-grid-2">
            <div class="pb-field">
              <label for="po-plate" class="pb-label"><?= esc(t('procurement.partner_plate_label')) ?></label>
              <input type="text" id="po-plate" name="police_number" class="pb-input pb-mono" placeholder="DK 1889 XY" required>
            </div>
            <div class="pb-field">
              <label for="po-cond" class="pb-label"><?= esc(t('procurement.cond_notes_label')) ?></label>
              <input type="text" id="po-cond" name="physical_condition_notes" class="pb-input" placeholder="<?= esc(t('procurement.cond_notes_ph')) ?>">
            </div>
          </div>
          <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="pb-btn pb-btn-success" data-loading-text="<?= esc(t('procurement.recording_unit')) ?>"><?= esc(t('procurement.confirm_receive_btn')) ?></button>
          </div>
        </form>
      </section>
    <?php endif; ?>
  </div>

  <aside class="pb-card pb-card-surface" aria-labelledby="vendor-info-title">
    <div class="pb-card-head">
      <h2 id="vendor-info-title"><?= esc(t('procurement.vendor_payable_title')) ?></h2>
    </div>
    <div class="pb-kv-list">
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('procurement.col_vendor')) ?></span><strong><?= esc($po['vendor_name']) ?></strong></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('procurement.contact_person')) ?></span><span><?= esc($po['contact_person']) ?> (<?= esc($po['phone_number']) ?>)</span></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('procurement.dest_account')) ?></span><span class="pb-mono"><?= esc($po['bank_name'] . ' ' . $po['bank_account_number']) ?></span></div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('procurement.account_holder')) ?></span><span><?= esc($po['bank_account_name']) ?></span></div>
      <div class="pb-kv-row">
        <span class="pb-strong"><?= esc(t('procurement.col_partner_cost')) ?></span>
        <span class="pb-price pb-text-error">Rp <?= number_format((float) $po['total_cost'], 0, ',', '.') ?></span>
      </div>
    </div>

    <?php if (! empty($payable)): ?>
      <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--pb-border); display: flex; justify-content: space-between; align-items: center;">
        <span class="pb-badge <?= $payable['status'] === 'Settled' ? 'pb-badge-success' : 'pb-badge-warning' ?>">
          <?= esc(status_label((string) $payable['status'])) ?>
        </span>
        <?php if (can('finance.view')): ?>
          <a href="<?= base_url('finance/payables') ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('procurement.open_partner_ap')) ?></a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </aside>
</div>

<?= $this->endSection() ?>