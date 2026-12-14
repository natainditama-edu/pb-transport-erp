<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var list<array<string, mixed>> $alerts
 * @var list<array<string, mixed>> $logs
 * @var list<array<string, mixed>> $vehicles
 */
?>

<?= $this->section('content') ?>

<nav class="pb-subnav" aria-label="<?= esc(t('nav.maintenance')) ?>">
  <a href="<?= base_url('fleet/maintenance') ?>" class="pb-chip" aria-current="page"><?= esc(t('nav.maintenance')) ?></a>
  <a href="<?= base_url('fleet/odometer') ?>" class="pb-chip"><?= esc(t('nav.odometer')) ?></a>
</nav>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('fleet.maint_title')) ?></h1>
  </div>
  <?php if (can('fleet.maintenance')): ?>
    <div class="pb-page-actions">
      <button type="button" class="pb-btn pb-btn-primary" data-dialog-open="dialog-add-maint"><?= esc(t('fleet.schedule_maint_btn')) ?></button>
    </div>
  <?php endif; ?>
</div>

<?php if (! empty($alerts)): ?>
  <div class="pb-alert pb-alert-warning" role="region" aria-label="<?= esc(t('fleet.maint_threshold_alert')) ?>">
    <div>
      <strong><?= esc(t('fleet.maint_threshold_alert')) ?></strong>
      <?php foreach ($alerts as $i => $a): ?>
        <?= $i > 0 ? ', ' : ' ' ?>
        <span class="pb-mono"><?= esc($a['police_number']) ?></span> (<?= number_format((int) $a['km_accumulated'], 0, ',', '.') ?> KM)
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('fleet.maint_title')) ?>">
  <?php if (empty($logs)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('fleet.empty_maint_title')) ?></h2>
      <p><?= esc(t('fleet.empty_maint_desc')) ?></p>
      <?php if (can('fleet.maintenance')): ?>
        <button type="button" class="pb-btn pb-btn-primary" data-dialog-open="dialog-add-maint"><?= esc(t('fleet.schedule_maint_btn')) ?></button>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('fleet.search_maint')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('common.units')) ?></th>
            <th><?= esc(t('fleet.col_type_date')) ?></th>
            <th><?= esc(t('fleet.col_workshop')) ?></th>
            <th><?= esc(t('fleet.col_cost')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
            <th data-nosort><?= esc(t('common.actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td>
                <span class="pb-plate"><?= esc($l['police_number']) ?></span>
                <div class="pb-muted text-xs" style="margin-top: 2px;"><?= esc($l['brand'] . ' ' . $l['model']) ?></div>
              </td>
              <td>
                <div class="pb-strong"><?= esc(status_label((string) $l['service_type'])) ?></div>
                <div class="pb-muted text-xs"><?= date('d/m/Y', strtotime((string) $l['service_date'])) ?> · <span class="pb-mono"><?= number_format((int) $l['km_at_service'], 0, ',', '.') ?> KM</span></div>
              </td>
              <td>
                <div class="pb-strong"><?= esc($l['workshop_name']) ?></div>
              </td>
              <td class="pb-price" data-sort-value="<?= (float) $l['service_cost'] ?>">Rp <?= number_format((float) $l['service_cost'], 0, ',', '.') ?></td>
              <td>
                <span class="pb-badge <?= $l['status'] === 'Completed' ? 'pb-badge-success' : 'pb-badge-error' ?>">
                  <?= esc(status_label((string) $l['status'])) ?>
                </span>
              </td>
              <td>
                <?php if ($l['status'] !== 'Completed' && can('fleet.maintenance')): ?>
                  <form action="<?= base_url('fleet/maintenance/complete/' . $l['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="pb-btn pb-btn-success pb-btn-sm"><?= esc(t('fleet.mark_completed_btn')) ?></button>
                  </form>
                <?php elseif ($l['status'] !== 'Completed'): ?>
                  <span class="pb-muted text-xs"><?= esc(t('common.in_progress')) ?></span>
                <?php else: ?>
                  <span class="pb-muted text-xs"><?= esc(t('common.unit_ready')) ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php if (can('fleet.maintenance')): ?>
  <dialog id="dialog-add-maint" class="pb-dialog" aria-labelledby="dlg-maint-title">
    <form action="<?= base_url('fleet/maintenance/store') ?>" method="post">
      <?= csrf_field() ?>
      <div class="pb-dialog-head">
        <h2 id="dlg-maint-title"><?= esc(t('fleet.dlg_maint_title')) ?></h2>
        <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
      </div>
      <div class="pb-dialog-body pb-form-grid">
        <div class="pb-field">
          <label for="m-veh" class="pb-label"><?= esc(t('fleet.select_internal_unit')) ?></label>
          <select id="m-veh" name="vehicle_id" class="pb-select" required>
            <?php foreach ($vehicles as $v): ?>
              <option value="<?= (int) $v['id'] ?>"><?= esc($v['police_number'] . ' · ' . $v['model']) ?> (<?= number_format((int) $v['current_odometer'], 0, ',', '.') ?> KM)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="m-type" class="pb-label"><?= esc(t('fleet.work_category')) ?></label>
            <select id="m-type" name="service_type" class="pb-select" required>
              <option value="ROUTINE_5000KM"><?= esc(status_label('ROUTINE_5000KM')) ?></option>
              <option value="REPAIR"><?= esc(status_label('REPAIR')) ?></option>
              <option value="TIRE_REPLACEMENT"><?= esc(status_label('TIRE_REPLACEMENT')) ?></option>
            </select>
          </div>
          <div class="pb-field">
            <label for="m-date" class="pb-label"><?= esc(t('fleet.service_date_label')) ?></label>
            <input type="text" data-datepicker id="m-date" name="service_date" class="pb-input" value="<?= date('Y-m-d') ?>" required>
          </div>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="m-ws" class="pb-label"><?= esc(t('fleet.workshop_name_label')) ?></label>
            <input type="text" id="m-ws" name="workshop_name" class="pb-input" value="Auto2000 Denpasar" required>
          </div>
          <div class="pb-field">
            <label for="m-cost" class="pb-label"><?= esc(t('fleet.est_cost_label')) ?></label>
            <div class="pb-input-group">
              <span class="pb-input-prefix" aria-hidden="true">Rp</span>
              <input type="text" inputmode="numeric" data-currency id="m-cost" name="service_cost" class="pb-input pb-mono" value="850.000" required>
            </div>
          </div>
        </div>
        <div class="pb-field">
          <label for="m-desc" class="pb-label"><?= esc(t('fleet.work_desc_label')) ?></label>
          <textarea id="m-desc" name="description" class="pb-textarea" placeholder="<?= esc(t('fleet.work_desc_ph')) ?>" required></textarea>
        </div>
      </div>
      <div class="pb-dialog-foot">
        <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
        <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('fleet.save_schedule_btn')) ?></button>
      </div>
    </form>
  </dialog>
<?php endif; ?>

<?= $this->endSection() ?>