<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('master.customers_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('master.customers_sub')) ?></p>
  </div>
  <?php if (can('master.customers.manage')): ?>
    <div class="pb-page-actions">
      <button type="button" class="pb-btn pb-btn-primary" data-dialog-open="dialog-add-cust"><?= esc(t('master.add_customer_btn')) ?></button>
    </div>
  <?php endif; ?>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('master.customers_title')) ?>">
  <div class="pb-table-wrap">
    <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('master.search_customers')) ?>">
      <thead>
        <tr>
          <th><?= esc(t('accounting.col_code')) ?></th>
          <th><?= esc(t('sales.col_customer')) ?></th>
          <th><?= esc(t('master.col_contact')) ?></th>
          <th><?= esc(t('sales.cust_id_label')) ?></th>
          <th><?= esc(t('master.col_hotel_addr')) ?></th>
          <th><?= esc(t('master.col_verification')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td class="pb-mono pb-strong"><?= esc($c['customer_code']) ?></td>
            <td class="pb-strong"><?= esc($c['name']) ?></td>
            <td>
              <div><?= esc($c['phone']) ?></div>
              <?php if (! empty($c['email'])): ?>
                <div class="pb-muted text-xs"><?= esc($c['email']) ?></div>
              <?php endif; ?>
            </td>
            <td class="pb-mono"><?= esc($c['identity_number']) ?></td>
            <td><?= esc($c['address'] ?: '-') ?></td>
            <td>
              <span class="pb-badge <?= (int) $c['is_verified'] === 1 ? 'pb-badge-success' : 'pb-badge-warning' ?>">
                <?= (int) $c['is_verified'] === 1 ? esc(t('common.verified')) : esc(t('common.pending')) ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if (can('master.customers.manage')): ?>
<dialog id="dialog-add-cust" class="pb-dialog" aria-labelledby="dlg-add-cust-title">
  <form action="<?= base_url('master/customers/store') ?>" method="post">
    <?= csrf_field() ?>
    <div class="pb-dialog-head">
      <h2 id="dlg-add-cust-title"><?= esc(t('sales.quick_cust_title')) ?></h2>
      <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
    </div>
    <div class="pb-dialog-body pb-form-grid">
      <div class="pb-field">
        <label for="nc-name" class="pb-label"><?= esc(t('sales.cust_name_label')) ?></label>
        <input type="text" id="nc-name" name="name" class="pb-input" placeholder="<?= esc(t('master.cust_name_ph')) ?>" required>
      </div>
      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="nc-ph" class="pb-label"><?= esc(t('sales.cust_phone_label')) ?></label>
          <input type="tel" id="nc-ph" name="phone" class="pb-input" placeholder="0812..." required>
        </div>
        <div class="pb-field">
          <label for="nc-em" class="pb-label"><?= esc(t('master.email_optional_label')) ?></label>
          <input type="email" id="nc-em" name="email" class="pb-input" placeholder="email@domain.com">
        </div>
      </div>
      <div class="pb-field">
        <label for="nc-id" class="pb-label"><?= esc(t('sales.cust_id_label')) ?></label>
        <input type="text" id="nc-id" name="identity_number" class="pb-input pb-mono" placeholder="<?= esc(t('master.cust_id_ph')) ?>" required>
      </div>
      <div class="pb-field">
        <label for="nc-addr" class="pb-label"><?= esc(t('sales.cust_addr_label')) ?></label>
        <textarea id="nc-addr" name="address" class="pb-textarea" placeholder="<?= esc(t('master.cust_addr_ph')) ?>"></textarea>
      </div>
    </div>
    <div class="pb-dialog-foot">
      <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
      <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('sales.save_customer')) ?></button>
    </div>
  </form>
</dialog>
<?php endif; ?>

<?= $this->endSection() ?>
