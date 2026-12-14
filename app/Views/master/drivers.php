<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('master.drivers_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('master.drivers_sub')) ?></p>
  </div>
  <?php if (can('master.drivers.manage')): ?>
    <div class="pb-page-actions">
      <button type="button" class="pb-btn pb-btn-primary" data-dialog-open="dialog-add-driver"><?= esc(t('master.add_driver_btn')) ?></button>
    </div>
  <?php endif; ?>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('master.drivers_title')) ?>">
  <div class="pb-table-wrap">
    <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('master.search_drivers')) ?>">
      <thead>
        <tr>
          <th><?= esc(t('accounting.col_code')) ?></th>
          <th><?= esc(t('master.col_full_name')) ?></th>
          <th>WhatsApp</th>
          <th><?= esc(t('master.col_sim_no')) ?></th>
          <th><?= esc(t('master.col_valid_until')) ?></th>
          <th><?= esc(t('common.status')) ?></th>
          <?php if (can('master.drivers.manage')): ?><th data-nosort><?= esc(t('common.edit')) ?></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($drivers as $d): ?>
          <?php
            $expired = strtotime((string) $d['sim_expiry_date']) < time();
            $stCls   = match ((string) $d['status']) {
                'AVAILABLE' => 'pb-badge-success',
                'ASSIGNED'  => 'pb-badge-promo',
                default     => 'pb-badge-warning',
            };
          ?>
          <tr>
            <td class="pb-mono pb-strong"><?= esc($d['driver_code']) ?></td>
            <td class="pb-strong"><?= esc($d['full_name']) ?></td>
            <td><?= esc($d['phone_number']) ?></td>
            <td class="pb-mono"><?= esc($d['sim_number']) ?></td>
            <td>
              <span style="color: <?= $expired ? 'var(--pb-error)' : 'var(--pb-text)' ?>; font-weight: <?= $expired ? '700' : '400' ?>;">
                <?= date('d/m/Y', strtotime((string) $d['sim_expiry_date'])) ?>
              </span>
            </td>
            <td><span class="pb-badge <?= $stCls ?>"><?= esc(status_label((string) $d['status'])) ?></span></td>
            <?php if (can('master.drivers.manage')): ?>
              <td>
                <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-open="dialog-edit-drv-<?= (int) $d['id'] ?>"><?= esc(t('common.edit')) ?></button>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if (can('master.drivers.manage')): ?>
<?php foreach ($drivers as $d): ?>
  <dialog id="dialog-edit-drv-<?= (int) $d['id'] ?>" class="pb-dialog" aria-labelledby="dlg-ed-title-<?= (int) $d['id'] ?>">
    <form action="<?= base_url('master/drivers/update/' . $d['id']) ?>" method="post">
      <?= csrf_field() ?>
      <div class="pb-dialog-head">
        <h2 id="dlg-ed-title-<?= (int) $d['id'] ?>"><?= esc(t('master.edit_driver_prefix') . ' ' . $d['driver_code']) ?></h2>
        <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
      </div>
      <div class="pb-dialog-body pb-form-grid">
        <div class="pb-field">
          <label for="ed-name-<?= (int) $d['id'] ?>" class="pb-label"><?= esc(t('master.col_full_name')) ?></label>
          <input type="text" id="ed-name-<?= (int) $d['id'] ?>" name="full_name" class="pb-input" value="<?= esc($d['full_name']) ?>" required>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="ed-ph-<?= (int) $d['id'] ?>" class="pb-label"><?= esc(t('sales.cust_phone_label')) ?></label>
            <input type="tel" id="ed-ph-<?= (int) $d['id'] ?>" name="phone_number" class="pb-input" value="<?= esc($d['phone_number']) ?>" required>
          </div>
          <div class="pb-field">
            <label for="ed-st-<?= (int) $d['id'] ?>" class="pb-label"><?= esc(t('master.readiness_label')) ?></label>
            <select id="ed-st-<?= (int) $d['id'] ?>" name="status" class="pb-select">
              <option value="AVAILABLE" <?= $d['status'] === 'AVAILABLE' ? 'selected' : '' ?>><?= esc(status_label('AVAILABLE')) ?></option>
              <option value="ASSIGNED" <?= $d['status'] === 'ASSIGNED' ? 'selected' : '' ?>><?= esc(status_label('ASSIGNED')) ?></option>
              <option value="OFF_DUTY" <?= $d['status'] === 'OFF_DUTY' ? 'selected' : '' ?>><?= esc(status_label('OFF_DUTY')) ?></option>
            </select>
          </div>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="ed-sim-<?= (int) $d['id'] ?>" class="pb-label"><?= esc(t('master.col_sim_no')) ?></label>
            <input type="text" id="ed-sim-<?= (int) $d['id'] ?>" name="sim_number" class="pb-input pb-mono" value="<?= esc($d['sim_number']) ?>" required>
          </div>
          <div class="pb-field">
            <label for="ed-exp-<?= (int) $d['id'] ?>" class="pb-label"><?= esc(t('master.col_valid_until')) ?></label>
            <input type="text" data-datepicker id="ed-exp-<?= (int) $d['id'] ?>" name="sim_expiry_date" class="pb-input" value="<?= esc($d['sim_expiry_date']) ?>" required>
          </div>
        </div>
      </div>
      <div class="pb-dialog-foot">
        <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
        <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('common.save_changes')) ?></button>
      </div>
    </form>
  </dialog>
<?php endforeach; ?>

<dialog id="dialog-add-driver" class="pb-dialog" aria-labelledby="dlg-add-drv-title">
  <form action="<?= base_url('master/drivers/store') ?>" method="post">
    <?= csrf_field() ?>
    <div class="pb-dialog-head">
      <h2 id="dlg-add-drv-title"><?= esc(t('master.add_driver_title')) ?></h2>
      <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
    </div>
    <div class="pb-dialog-body pb-form-grid">
      <div class="pb-field">
        <label for="nd-name" class="pb-label"><?= esc(t('master.col_full_name')) ?></label>
        <input type="text" id="nd-name" name="full_name" class="pb-input" placeholder="<?= esc(t('master.driver_name_ph')) ?>" required>
      </div>
      <div class="pb-field">
        <label for="nd-ph" class="pb-label"><?= esc(t('sales.cust_phone_label')) ?></label>
        <input type="tel" id="nd-ph" name="phone_number" class="pb-input" placeholder="081339..." required>
      </div>
      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="nd-sim" class="pb-label"><?= esc(t('master.col_sim_no')) ?></label>
          <input type="text" id="nd-sim" name="sim_number" class="pb-input pb-mono" placeholder="SIM-A-5171..." required>
        </div>
        <div class="pb-field">
          <label for="nd-exp" class="pb-label"><?= esc(t('master.col_valid_until')) ?></label>
          <input type="text" data-datepicker id="nd-exp" name="sim_expiry_date" class="pb-input" value="<?= date('Y-m-d', strtotime('+3 years')) ?>" required>
        </div>
      </div>
    </div>
    <div class="pb-dialog-foot">
      <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
      <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('master.save_driver_btn')) ?></button>
    </div>
  </form>
</dialog>
<?php endif; ?>

<?= $this->endSection() ?>
