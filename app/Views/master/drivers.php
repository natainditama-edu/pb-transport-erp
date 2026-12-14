<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var string $selectedFilter
 * @var array<string, int> $counts
 * @var list<array<string, mixed>> $drivers
 */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('master.drivers_title')) ?></h1>
  </div>
  <?php if (can('master.drivers.manage')): ?>
    <div class="pb-page-actions">
      <button type="button" class="pb-btn pb-btn-primary" data-dialog-open="dialog-add-driver"><?= esc(t('master.add_driver_btn')) ?></button>
    </div>
  <?php endif; ?>
</div>

<div class="pb-filter-bar" role="group" aria-label="<?= esc(t('common.filter')) ?>">
  <a href="<?= base_url('master/drivers') ?>" class="pb-chip <?= $selectedFilter === '' ? 'is-active' : '' ?>"><?= esc(t('common.all')) ?></a>
  <a href="<?= base_url('master/drivers?filter=ACTIVE') ?>" class="pb-chip <?= $selectedFilter === 'ACTIVE' ? 'is-active' : '' ?>">
    <?= esc(t('master.filter_active_drivers')) ?> (<?= (int) ($counts['total'] ?? 0) ?>)
  </a>
  <a href="<?= base_url('master/drivers?filter=PERMANENT') ?>" class="pb-chip <?= $selectedFilter === 'PERMANENT' ? 'is-active' : '' ?>">
    <?= esc(status_label('PERMANENT')) ?> (<?= (int) ($counts['permanent'] ?? 0) ?>)
  </a>
  <a href="<?= base_url('master/drivers?filter=FREELANCE') ?>" class="pb-chip <?= $selectedFilter === 'FREELANCE' ? 'is-active' : '' ?>">
    <?= esc(status_label('FREELANCE')) ?> (<?= (int) ($counts['freelance'] ?? 0) ?>)
  </a>
  <a href="<?= base_url('master/drivers?filter=INACTIVE') ?>" class="pb-chip <?= $selectedFilter === 'INACTIVE' ? 'is-active' : '' ?>">
    <?= esc(t('master.filter_inactive_drivers')) ?> (<?= (int) ($counts['inactive'] ?? 0) ?>)
  </a>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('master.drivers_title')) ?>">
  <div class="pb-table-wrap">
    <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('master.search_drivers')) ?>">
      <thead>
        <tr>
          <th><?= esc(t('master.col_full_name')) ?></th>
          <th><?= esc(t('master.driver_type_label')) ?></th>
          <th><?= esc(t('master.col_contact')) ?></th>
          <th><?= esc(t('common.status')) ?></th>
          <?php if (can('master.drivers.manage')): ?><th data-nosort><?= esc(t('common.actions')) ?></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($drivers as $d): ?>
          <?php
          $dType = (string) ($d['driver_type'] ?? 'PERMANENT');
          $dStat = (string) $d['status'];
          $stCls = match ($dStat) {
            'AVAILABLE' => 'pb-badge-success',
            'ASSIGNED'  => 'pb-badge-promo',
            'INACTIVE'  => 'pb-badge-error',
            default     => 'pb-badge-warning',
          };
          ?>
          <tr>
            <td>
              <div class="pb-strong"><?= esc($d['full_name']) ?></div>
              <div class="pb-muted pb-mono text-xs"><?= esc($d['driver_code']) ?></div>
            </td>
            <td>
              <span class="pb-badge <?= $dType === 'FREELANCE' ? 'pb-badge-warning' : '' ?>">
                <?= esc(status_label($dType)) ?>
              </span>
            </td>
            <td><?= esc($d['phone_number']) ?></td>
            <td><span class="pb-badge <?= $stCls ?>"><?= esc(status_label($dStat)) ?></span></td>
            <?php if (can('master.drivers.manage')): ?>
              <td>
                <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                  <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-open="dialog-edit-drv-<?= (int) $d['id'] ?>"><?= esc(t('common.edit')) ?></button>
                  <?php if ($dStat === 'INACTIVE'): ?>
                    <form action="<?= base_url('master/drivers/update/' . (int) $d['id']) ?>" method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="driver_type" value="<?= esc($dType) ?>">
                      <input type="hidden" name="full_name" value="<?= esc($d['full_name']) ?>">
                      <input type="hidden" name="phone_number" value="<?= esc($d['phone_number']) ?>">
                      <input type="hidden" name="sim_number" value="<?= esc($d['sim_number']) ?>">
                      <input type="hidden" name="status" value="AVAILABLE">
                      <button type="submit" class="pb-btn pb-btn-success pb-btn-sm"><?= esc(t('master.reactivate_driver_btn')) ?></button>
                    </form>
                  <?php elseif ($dStat !== 'ASSIGNED'): ?>
                    <form action="<?= base_url('master/drivers/update/' . (int) $d['id']) ?>" method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="driver_type" value="<?= esc($dType) ?>">
                      <input type="hidden" name="full_name" value="<?= esc($d['full_name']) ?>">
                      <input type="hidden" name="phone_number" value="<?= esc($d['phone_number']) ?>">
                      <input type="hidden" name="sim_number" value="<?= esc($d['sim_number']) ?>">
                      <input type="hidden" name="status" value="INACTIVE">
                      <button type="submit" class="pb-btn pb-btn-secondary pb-btn-sm" style="color: var(--pb-error);"><?= esc(t('master.deactivate_driver_btn')) ?></button>
                    </form>
                  <?php endif; ?>
                </div>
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
    <?php $dType = (string) ($d['driver_type'] ?? 'PERMANENT'); ?>
    <dialog id="dialog-edit-drv-<?= (int) $d['id'] ?>" class="pb-dialog" aria-labelledby="dlg-ed-title-<?= (int) $d['id'] ?>">
      <form action="<?= base_url('master/drivers/update/' . (int) $d['id']) ?>" method="post">
        <?= csrf_field() ?>
        <div class="pb-dialog-head">
          <h2 id="dlg-ed-title-<?= (int) $d['id'] ?>"><?= esc(t('master.edit_driver_prefix') . ' ' . $d['driver_code']) ?></h2>
          <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
        </div>
        <div class="pb-dialog-body pb-form-grid">
          <div class="pb-form-grid pb-form-grid-2">
            <div class="pb-field">
              <label for="ed-name-<?= (int) $d['id'] ?>" class="pb-label"><?= esc(t('master.col_full_name')) ?></label>
              <input type="text" id="ed-name-<?= (int) $d['id'] ?>" name="full_name" class="pb-input" value="<?= esc($d['full_name']) ?>" required>
            </div>
            <div class="pb-field">
              <label for="ed-type-<?= (int) $d['id'] ?>" class="pb-label"><?= esc(t('master.driver_type_label')) ?></label>
              <select id="ed-type-<?= (int) $d['id'] ?>" name="driver_type" class="pb-select">
                <option value="PERMANENT" <?= $dType === 'PERMANENT' ? 'selected' : '' ?>><?= esc(status_label('PERMANENT')) ?></option>
                <option value="FREELANCE" <?= $dType === 'FREELANCE' ? 'selected' : '' ?>><?= esc(status_label('FREELANCE')) ?></option>
              </select>
            </div>
          </div>
          <div class="pb-form-grid pb-form-grid-2">
            <div class="pb-field">
              <label for="ed-ph-<?= (int) $d['id'] ?>" class="pb-label"><?= esc(t('sales.cust_phone_label')) ?></label>
              <input type="tel" id="ed-ph-<?= (int) $d['id'] ?>" name="phone_number" class="pb-input" value="<?= esc($d['phone_number']) ?>" required>
            </div>
            <div class="pb-field">
              <label for="ed-sim-<?= (int) $d['id'] ?>" class="pb-label"><?= esc(t('master.col_sim_no')) ?></label>
              <input type="text" id="ed-sim-<?= (int) $d['id'] ?>" name="sim_number" class="pb-input pb-mono" value="<?= esc($d['sim_number']) ?>" required>
            </div>
          </div>
          <div class="pb-field">
            <label for="ed-st-<?= (int) $d['id'] ?>" class="pb-label"><?= esc(t('master.readiness_label')) ?></label>
            <select id="ed-st-<?= (int) $d['id'] ?>" name="status" class="pb-select">
              <option value="AVAILABLE" <?= $d['status'] === 'AVAILABLE' ? 'selected' : '' ?>><?= esc(status_label('AVAILABLE')) ?></option>
              <option value="ASSIGNED" <?= $d['status'] === 'ASSIGNED' ? 'selected' : '' ?>><?= esc(status_label('ASSIGNED')) ?></option>
              <option value="OFF_DUTY" <?= $d['status'] === 'OFF_DUTY' ? 'selected' : '' ?>><?= esc(status_label('OFF_DUTY')) ?></option>
              <option value="INACTIVE" <?= $d['status'] === 'INACTIVE' ? 'selected' : '' ?>><?= esc(status_label('INACTIVE')) ?></option>
            </select>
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
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="nd-name" class="pb-label"><?= esc(t('master.col_full_name')) ?></label>
            <input type="text" id="nd-name" name="full_name" class="pb-input" placeholder="<?= esc(t('master.driver_name_ph')) ?>" required>
          </div>
          <div class="pb-field">
            <label for="nd-type" class="pb-label"><?= esc(t('master.driver_type_label')) ?></label>
            <select id="nd-type" name="driver_type" class="pb-select" required>
              <option value="PERMANENT"><?= esc(status_label('PERMANENT')) ?></option>
              <option value="FREELANCE"><?= esc(status_label('FREELANCE')) ?></option>
            </select>
          </div>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="nd-ph" class="pb-label"><?= esc(t('sales.cust_phone_label')) ?></label>
            <input type="tel" id="nd-ph" name="phone_number" class="pb-input" placeholder="081339..." required>
          </div>
          <div class="pb-field">
            <label for="nd-sim" class="pb-label"><?= esc(t('master.col_sim_no')) ?></label>
            <input type="text" id="nd-sim" name="sim_number" class="pb-input pb-mono" placeholder="SIM-A-5171..." required>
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