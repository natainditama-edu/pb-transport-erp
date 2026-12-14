<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $po
 * @var list<array<string, mixed>> $items
 * @var array<string, mixed>|null $payable
 * @var list<array<string, mixed>> $vendors
 */
$poStatus  = (string) $po['status'];
$canCancel = in_array($poStatus, ['DRAFT', 'APPROVED'], true) && can('procurement.cancel');
$badgeCls  = match ($poStatus) {
  'UNIT_RECEIVED', 'CLOSED' => 'pb-badge-success',
  'APPROVED'               => 'pb-badge-promo',
  'CANCELLED'              => 'pb-badge-error',
  default                  => 'pb-badge-warning',
};
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
      <h1 class="pb-mono text-2xl"><?= esc($po['po_number']) ?></h1>
      <span class="pb-badge <?= $badgeCls ?>">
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
    <?php if ($po['status'] === 'DRAFT' && can('procurement.approve')): ?>
      <form action="<?= base_url('procurement/orders/approve/' . $po['id']) ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('procurement.approve_btn')) ?></button>
      </form>
    <?php endif; ?>
    <?php if ($canCancel): ?>
      <button type="button" class="pb-btn pb-btn-secondary" style="color: var(--pb-error); border-color: var(--pb-error-border);" data-dialog-open="dialog-cancel-po"><?= esc(t('procurement.cancel_btn')) ?></button>
    <?php endif; ?>
    <a href="<?= base_url('procurement/orders') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
  </div>
</div>

<?php if ($poStatus === 'CANCELLED'): ?>
  <div class="pb-alert pb-alert-error" role="status">
    <div>
      <strong><?= esc(t('procurement.cancelled_banner')) ?>:</strong>
      <?= esc((string) ($po['cancel_reason'] ?? '-')) ?>
      <?php if (! empty($po['cancelled_at'])): ?>
        <span class="pb-mono text-xs">(<?= date('d/m/Y H:i', strtotime((string) $po['cancelled_at'])) ?>)</span>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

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

    <?php if (in_array($po['status'], ['DRAFT', 'APPROVED'], true) && can('procurement.receive')): ?>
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
        <span class="pb-badge <?= $payable['status'] === 'PAID' ? 'pb-badge-success' : 'pb-badge-warning' ?>">
          <?= esc(status_label((string) $payable['status'])) ?>
        </span>
        <?php if (can('finance.view')): ?>
          <a href="<?= base_url('finance/payables') ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('procurement.open_partner_ap')) ?></a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </aside>
</div>

<?php if ($canCancel): ?>
  <dialog id="dialog-cancel-po" class="pb-dialog" aria-labelledby="dlg-cancel-po-title">
    <form action="<?= base_url('procurement/orders/cancel/' . (int) $po['id']) ?>" method="post">
      <?= csrf_field() ?>
      <div class="pb-dialog-head">
        <h2 id="dlg-cancel-po-title"><?= esc(t('procurement.cancel_title', [$po['po_number']])) ?></h2>
        <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
      </div>
      <div class="pb-dialog-body pb-form-grid">
        <p class="pb-help"><?= esc(t('procurement.cancel_help')) ?></p>
        <div class="pb-field">
          <label for="cpo-reason" class="pb-label"><?= esc(t('fields.cancel_reason')) ?></label>
          <textarea id="cpo-reason" name="cancel_reason" class="pb-textarea" maxlength="255" required placeholder="<?= esc(t('procurement.cancel_reason_ph')) ?>"><?= esc(old('cancel_reason', '')) ?></textarea>
        </div>
        <div class="pb-field">
          <label for="cpo-vendor" class="pb-label"><?= esc(t('fields.replacement_vendor_id')) ?></label>
          <select id="cpo-vendor" name="replacement_vendor_id" class="pb-select" aria-describedby="cpo-vendor-help">
            <option value=""><?= esc(t('procurement.no_replacement')) ?></option>
            <?php foreach ($vendors as $v): ?>
              <?php if ((int) $v['id'] === (int) $po['vendor_id']) continue; ?>
              <option value="<?= (int) $v['id'] ?>"><?= esc($v['vendor_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <p id="cpo-vendor-help" class="pb-help"><?= esc(t('procurement.replacement_help')) ?></p>
        </div>
      </div>
      <div class="pb-dialog-foot">
        <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
        <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('procurement.cancel_submit')) ?></button>
      </div>
    </form>
  </dialog>
<?php endif; ?>

<?= $this->endSection() ?>