<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $customer
 * @var list<array<string, mixed>> $orders
 * @var bool $hasPhoto
 * @var int|float $maxMb
 */
$cid        = (int) $customer['id'];
$isVerified = (int) $customer['is_verified'] === 1;
$canManage  = can('master.customers.manage');
$fmt        = static fn (?string $dt): string => $dt ? date('d/m/Y H:i', strtotime($dt)) : '-';
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      <h1><?= esc($customer['name']) ?></h1>
      <span class="pb-badge <?= $isVerified ? 'pb-badge-success' : 'pb-badge-warning' ?>"><?= esc($isVerified ? t('common.verified') : t('common.pending')) ?></span>
    </div>
    <p class="pb-page-subtitle pb-mono"><?= esc($customer['customer_code']) ?></p>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('master/customers') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
    <?php if ($canManage): ?>
      <button type="button" class="pb-btn pb-btn-secondary" data-dialog-open="dialog-edit-cust"><?= esc(t('common.edit')) ?></button>
    <?php endif; ?>
    <?php if (can('sales.create')): ?>
      <a href="<?= base_url('sales/orders/create?customer_id=' . $cid) ?>" class="pb-btn pb-btn-primary"><?= esc(t('dashboard.cta_create_order')) ?></a>
    <?php endif; ?>
  </div>
</div>

<div class="pb-split">
  <section class="pb-card pb-card-elevated" aria-labelledby="cust-info-title">
    <div class="pb-card-head">
      <h2 id="cust-info-title"><?= esc(t('customers.detail_title')) ?></h2>
    </div>
    <dl class="pb-detail-list">
      <dt><?= esc(t('sales.cust_phone_label')) ?></dt>
      <dd><?= esc($customer['phone']) ?></dd>
      <dt><?= esc(t('fields.email')) ?></dt>
      <dd><?= esc($customer['email'] ?: '-') ?></dd>
      <dt><?= esc(t('sales.cust_id_label')) ?></dt>
      <dd class="pb-mono"><?= esc($customer['identity_number']) ?></dd>
      <dt><?= esc(t('sales.cust_addr_label')) ?></dt>
      <dd><?= esc($customer['address'] ?: '-') ?></dd>
      <dt><?= esc(t('common.created_at')) ?></dt>
      <dd><?= esc($fmt($customer['created_at'] ?? null)) ?></dd>
      <dt><?= esc(t('common.updated_at')) ?></dt>
      <dd><?= esc($fmt($customer['updated_at'] ?? null)) ?></dd>
    </dl>
  </section>

  <section class="pb-card pb-card-elevated" aria-labelledby="cust-photo-title">
    <div class="pb-card-head">
      <div>
        <h2 id="cust-photo-title"><?= esc(t('customers.photo_title')) ?></h2>
        <p class="pb-muted text-xs"><?= esc($isVerified ? t('customers.verified_help') : t('customers.pending_help')) ?></p>
      </div>
    </div>

    <?php if ($hasPhoto): ?>
      <img src="<?= base_url('master/customers/identity-photo/' . $cid) . '?v=' . esc(substr(md5((string) $customer['identity_photo_path']), 0, 8), 'url') ?>"
        alt="<?= esc(t('customers.photo_alt', [$customer['name']])) ?>" class="pb-id-photo" loading="lazy">
    <?php else: ?>
      <div class="pb-state-box">
        <p><?= esc(t('customers.no_photo')) ?></p>
      </div>
    <?php endif; ?>

    <?php if ($canManage): ?>
      <form action="<?= base_url('master/customers/identity-photo/' . $cid) ?>" method="post" enctype="multipart/form-data" class="pb-form-grid" style="margin-top:1rem;">
        <?= csrf_field() ?>
        <div class="pb-field">
          <label for="cust-photo" class="pb-label"><?= esc($hasPhoto ? t('customers.replace_photo') : t('customers.upload_photo')) ?></label>
          <input type="file" id="cust-photo" name="identity_photo" class="pb-input" accept="image/jpeg,image/png,image/webp" required aria-describedby="cust-photo-help">
          <p id="cust-photo-help" class="pb-help"><?= esc(t('customers.photo_rules', [$maxMb])) ?></p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:.5rem;">
          <button type="submit" class="pb-btn pb-btn-secondary"><?= esc(t('customers.upload_btn')) ?></button>
        </div>
      </form>

      <?php if ($hasPhoto && ! $isVerified): ?>
        <form action="<?= base_url('master/customers/verify/' . $cid) ?>" method="post" style="margin-top:.75rem;" data-confirm="<?= esc(t('customers.verify_confirm')) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('customers.verify_btn')) ?></button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>

<section class="pb-card pb-card-elevated" style="margin-top:1rem;" aria-labelledby="cust-orders-title">
  <div class="pb-card-head">
    <h2 id="cust-orders-title"><?= esc(t('customers.orders_title')) ?></h2>
  </div>
  <?php if ($orders === []): ?>
    <p class="pb-muted"><?= esc(t('customers.no_orders')) ?></p>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table">
        <thead>
          <tr>
            <th><?= esc(t('sales.col_contract_no')) ?></th>
            <th><?= esc(t('sales.col_schedule_service')) ?></th>
            <th><?= esc(t('sales.col_value_balance')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><a href="<?= base_url('sales/orders/show/' . (int) $o['id']) ?>" class="pb-mono pb-link-strong"><?= esc($o['order_number']) ?></a></td>
              <td><?= date('d/m/Y', strtotime((string) $o['start_datetime'])) ?> <?= esc(t('common.to')) ?> <?= date('d/m/Y', strtotime((string) $o['end_datetime'])) ?></td>
              <td class="pb-price">Rp <?= number_format((float) $o['total_amount'], 0, ',', '.') ?></td>
              <td><span class="pb-badge"><?= esc(status_label((string) $o['status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php if ($canManage): ?>
  <dialog id="dialog-edit-cust" class="pb-dialog" aria-labelledby="dlg-edit-cust-title">
    <form action="<?= base_url('master/customers/update/' . $cid) ?>" method="post">
      <?= csrf_field() ?>
      <div class="pb-dialog-head">
        <h2 id="dlg-edit-cust-title"><?= esc(t('customers.edit_title')) ?></h2>
        <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
      </div>
      <div class="pb-dialog-body pb-form-grid">
        <div class="pb-field">
          <label for="ec-name" class="pb-label"><?= esc(t('sales.cust_name_label')) ?></label>
          <input type="text" id="ec-name" name="name" class="pb-input" maxlength="100" required value="<?= esc(old('name', (string) $customer['name'])) ?>">
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="ec-ph" class="pb-label"><?= esc(t('sales.cust_phone_label')) ?></label>
            <input type="tel" id="ec-ph" name="phone" class="pb-input" maxlength="20" required value="<?= esc(old('phone', (string) $customer['phone'])) ?>">
          </div>
          <div class="pb-field">
            <label for="ec-em" class="pb-label"><?= esc(t('master.email_optional_label')) ?></label>
            <input type="email" id="ec-em" name="email" class="pb-input" maxlength="100" value="<?= esc(old('email', (string) ($customer['email'] ?? ''))) ?>">
          </div>
        </div>
        <div class="pb-field">
          <label for="ec-id" class="pb-label"><?= esc(t('sales.cust_id_label')) ?></label>
          <input type="text" id="ec-id" name="identity_number" class="pb-input pb-mono" maxlength="30" required value="<?= esc(old('identity_number', (string) $customer['identity_number'])) ?>" aria-describedby="ec-id-help">
          <p id="ec-id-help" class="pb-help"><?= esc(t('customers.id_change_help')) ?></p>
        </div>
        <div class="pb-field">
          <label for="ec-addr" class="pb-label"><?= esc(t('sales.cust_addr_label')) ?></label>
          <textarea id="ec-addr" name="address" class="pb-textarea" maxlength="500"><?= esc(old('address', (string) ($customer['address'] ?? ''))) ?></textarea>
        </div>
      </div>
      <div class="pb-dialog-foot">
        <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
        <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('common.save')) ?></button>
      </div>
    </form>
  </dialog>
<?php endif; ?>

<?= $this->endSection() ?>
