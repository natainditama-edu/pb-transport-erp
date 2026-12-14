<?= $this->extend('layouts/main') ?>
<?php
/** @var list<array<string, mixed>> $vendors */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('master.vendors_title')) ?></h1>
  </div>
  <?php if (can('master.vendors.manage')): ?>
    <div class="pb-page-actions">
      <button type="button" class="pb-btn pb-btn-primary" data-dialog-open="dialog-add-vendor"><?= esc(t('master.add_vendor_btn')) ?></button>
    </div>
  <?php endif; ?>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('master.vendors_title')) ?>">
  <div class="pb-table-wrap">
    <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('master.search_vendors')) ?>">
      <thead>
        <tr>
          <th><?= esc(t('master.vendor_name_label')) ?></th>
          <th><?= esc(t('procurement.contact_person')) ?></th>
          <th><?= esc(t('procurement.dest_account')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($vendors as $v): ?>
          <tr>
            <td>
              <div class="pb-strong"><?= esc($v['vendor_name']) ?></div>
              <div class="pb-muted pb-mono text-xs"><?= esc($v['vendor_code']) ?></div>
            </td>
            <td>
              <div><?= esc($v['contact_person']) ?></div>
              <div class="pb-muted text-xs"><?= esc($v['phone_number']) ?></div>
            </td>
            <td>
              <div class="pb-mono"><?= esc($v['bank_name'] . ' ' . $v['bank_account_number']) ?></div>
              <div class="pb-muted text-xs"><?= esc($v['bank_account_name']) ?></div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if (can('master.vendors.manage')): ?>
  <dialog id="dialog-add-vendor" class="pb-dialog" aria-labelledby="dlg-add-vnd-title">
    <form action="<?= base_url('master/vendors/store') ?>" method="post">
      <?= csrf_field() ?>
      <div class="pb-dialog-head">
        <h2 id="dlg-add-vnd-title"><?= esc(t('master.add_vendor_title')) ?></h2>
        <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
      </div>
      <div class="pb-dialog-body pb-form-grid">
        <div class="pb-field">
          <label for="nv-vname" class="pb-label"><?= esc(t('master.vendor_name_label')) ?></label>
          <input type="text" id="nv-vname" name="vendor_name" class="pb-input" placeholder="<?= esc(t('master.vendor_name_ph')) ?>" required>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="nv-cp" class="pb-label"><?= esc(t('procurement.contact_person')) ?></label>
            <input type="text" id="nv-cp" name="contact_person" class="pb-input" placeholder="<?= esc(t('master.cp_ph')) ?>" required>
          </div>
          <div class="pb-field">
            <label for="nv-vph" class="pb-label"><?= esc(t('sales.cust_phone_label')) ?></label>
            <input type="tel" id="nv-vph" name="phone_number" class="pb-input" placeholder="0812..." required>
          </div>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="nv-bank" class="pb-label"><?= esc(t('master.bank_name_label')) ?></label>
            <input type="text" id="nv-bank" name="bank_name" class="pb-input" placeholder="<?= esc(t('master.bank_ph')) ?>" required>
          </div>
          <div class="pb-field">
            <label for="nv-acc" class="pb-label"><?= esc(t('master.bank_acc_no_label')) ?></label>
            <input type="text" id="nv-acc" name="bank_account_number" class="pb-input pb-mono" placeholder="<?= esc(t('master.acc_no_ph')) ?>" required>
          </div>
        </div>
        <div class="pb-field">
          <label for="nv-an" class="pb-label"><?= esc(t('procurement.account_holder')) ?></label>
          <input type="text" id="nv-an" name="bank_account_name" class="pb-input" placeholder="<?= esc(t('master.acc_holder_ph')) ?>" required>
        </div>
      </div>
      <div class="pb-dialog-foot">
        <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
        <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('master.save_vendor_btn')) ?></button>
      </div>
    </form>
  </dialog>
<?php endif; ?>

<?= $this->endSection() ?>