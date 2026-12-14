<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('master.vehicles_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('master.vehicles_sub')) ?></p>
  </div>
  <?php if (can('master.vehicles.manage')): ?>
    <div class="pb-page-actions">
      <button type="button" class="pb-btn pb-btn-primary" data-dialog-open="dialog-add-vehicle"><?= esc(t('master.add_vehicle_btn')) ?></button>
    </div>
  <?php endif; ?>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('master.vehicles_title')) ?>">
  <div class="pb-table-wrap">
    <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('master.search_vehicles')) ?>">
      <thead>
        <tr>
          <th><?= esc(t('sales.col_plate')) ?></th>
          <th><?= esc(t('master.col_unit_year')) ?></th>
          <th><?= esc(t('sales.category_label')) ?></th>
          <th><?= esc(t('master.col_ownership')) ?></th>
          <th>Odometer</th>
          <th><?= esc(t('master.col_progress_5000')) ?></th>
          <th><?= esc(t('common.status')) ?></th>
          <?php if (can('master.vehicles.manage')): ?><th data-nosort><?= esc(t('common.edit')) ?></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($vehicles as $v): ?>
          <?php
            $since = max(0, (int) $v['current_odometer'] - (int) $v['last_service_km']);
            $pct   = min(100, (int) round(($since / 5000) * 100));
            $st    = (string) $v['status'];
            $stCls = match ($st) {
                'AVAILABLE'   => 'pb-badge-success',
                'MAINTENANCE' => 'pb-badge-error',
                default       => 'pb-badge-warning',
            };
          ?>
          <tr>
            <td><span class="pb-plate"><?= esc($v['police_number']) ?></span></td>
            <td>
              <div class="pb-strong"><?= esc($v['brand'] . ' ' . $v['model']) ?></div>
              <div class="pb-muted text-xs"><?= (int) $v['year'] ?> · <?= esc(status_label((string) $v['transmission'])) ?> · <?= esc(status_label((string) $v['fuel_type'])) ?></div>
            </td>
            <td><?= esc($v['category_name']) ?></td>
            <td>
              <span class="pb-badge <?= $v['ownership_status'] === 'INTERNAL' ? '' : 'pb-badge-promo' ?>">
                <?= esc(status_label((string) $v['ownership_status'])) ?>
              </span>
            </td>
            <td class="pb-mono" data-sort-value="<?= (int) $v['current_odometer'] ?>"><?= number_format((int) $v['current_odometer'], 0, ',', '.') ?> KM</td>
            <td style="min-width: 148px;" data-sort-value="<?= $since ?>">
              <div class="pb-progress" role="progressbar" aria-valuenow="<?= $since ?>" aria-valuemin="0" aria-valuemax="5000" aria-label="<?= esc($v['police_number']) ?>">
                <div class="pb-progress-bar" style="width: <?= $pct ?>%;"></div>
              </div>
              <div class="pb-mono text-xs" style="margin-top: 4px; color: <?= $since >= 4500 ? 'var(--pb-error)' : 'var(--pb-text-secondary)' ?>;">
                <?= number_format($since, 0, ',', '.') ?> / 5.000 KM
              </div>
            </td>
            <td><span class="pb-badge <?= $stCls ?>"><?= esc(status_label($st)) ?></span></td>
            <?php if (can('master.vehicles.manage')): ?>
              <td>
                <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-open="dialog-edit-veh-<?= (int) $v['id'] ?>"><?= esc(t('common.edit')) ?></button>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if (can('master.vehicles.manage')): ?>
<?php foreach ($vehicles as $v): ?>
  <dialog id="dialog-edit-veh-<?= (int) $v['id'] ?>" class="pb-dialog" aria-labelledby="dlg-ev-title-<?= (int) $v['id'] ?>">
    <form action="<?= base_url('master/vehicles/update/' . $v['id']) ?>" method="post">
      <?= csrf_field() ?>
      <div class="pb-dialog-head">
        <h2 id="dlg-ev-title-<?= (int) $v['id'] ?>"><?= esc(t('master.edit_vehicle_prefix') . ' ' . $v['police_number']) ?></h2>
        <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
      </div>
      <div class="pb-dialog-body pb-form-grid">
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="ev-plate-<?= (int) $v['id'] ?>" class="pb-label"><?= esc(t('sales.col_plate')) ?></label>
            <input type="text" id="ev-plate-<?= (int) $v['id'] ?>" name="police_number" class="pb-input pb-mono" value="<?= esc($v['police_number']) ?>" required>
          </div>
          <div class="pb-field">
            <label for="ev-year-<?= (int) $v['id'] ?>" class="pb-label"><?= esc(t('master.year_label')) ?></label>
            <input type="text" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" id="ev-year-<?= (int) $v['id'] ?>" name="year" class="pb-input pb-mono" value="<?= (int) $v['year'] ?>" required>
          </div>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="ev-brand-<?= (int) $v['id'] ?>" class="pb-label"><?= esc(t('master.brand_label')) ?></label>
            <input type="text" id="ev-brand-<?= (int) $v['id'] ?>" name="brand" class="pb-input" value="<?= esc($v['brand']) ?>" required>
          </div>
          <div class="pb-field">
            <label for="ev-model-<?= (int) $v['id'] ?>" class="pb-label"><?= esc(t('master.model_label')) ?></label>
            <input type="text" id="ev-model-<?= (int) $v['id'] ?>" name="model" class="pb-input" value="<?= esc($v['model']) ?>" required>
          </div>
        </div>
        <div class="pb-form-grid pb-form-grid-3">
          <div class="pb-field">
            <label for="ev-cat-<?= (int) $v['id'] ?>" class="pb-label"><?= esc(t('sales.category_label')) ?></label>
            <select id="ev-cat-<?= (int) $v['id'] ?>" name="category_id" class="pb-select">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (int) $cat['id'] === (int) $v['category_id'] ? 'selected' : '' ?>><?= esc($cat['category_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="pb-field">
            <label for="ev-tr-<?= (int) $v['id'] ?>" class="pb-label"><?= esc(t('master.transmission_label')) ?></label>
            <select id="ev-tr-<?= (int) $v['id'] ?>" name="transmission" class="pb-select">
              <option value="MANUAL" <?= $v['transmission'] === 'MANUAL' ? 'selected' : '' ?>><?= esc(status_label('MANUAL')) ?></option>
              <option value="AUTOMATIC" <?= $v['transmission'] === 'AUTOMATIC' ? 'selected' : '' ?>><?= esc(status_label('AUTOMATIC')) ?></option>
            </select>
          </div>
          <div class="pb-field">
            <label for="ev-st-<?= (int) $v['id'] ?>" class="pb-label"><?= esc(t('common.status')) ?></label>
            <select id="ev-st-<?= (int) $v['id'] ?>" name="status" class="pb-select">
              <?php foreach (['AVAILABLE', 'RESERVED', 'IN_TRIP', 'MAINTENANCE'] as $stOpt): ?>
                <option value="<?= $stOpt ?>" <?= $v['status'] === $stOpt ? 'selected' : '' ?>><?= esc(status_label($stOpt)) ?></option>
              <?php endforeach; ?>
            </select>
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

<dialog id="dialog-add-vehicle" class="pb-dialog" aria-labelledby="dlg-add-veh-title">
  <form action="<?= base_url('master/vehicles/store') ?>" method="post">
    <?= csrf_field() ?>
    <div class="pb-dialog-head">
      <h2 id="dlg-add-veh-title"><?= esc(t('master.add_vehicle_title')) ?></h2>
      <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
    </div>
    <div class="pb-dialog-body pb-form-grid">
      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="nv-plate" class="pb-label"><?= esc(t('sales.col_plate')) ?></label>
          <input type="text" id="nv-plate" name="police_number" class="pb-input pb-mono" placeholder="DK 1401 PB" required>
        </div>
        <div class="pb-field">
          <label for="nv-cat" class="pb-label"><?= esc(t('sales.category_label')) ?></label>
          <select id="nv-cat" name="category_id" class="pb-select" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>"><?= esc($cat['category_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="nv-brand" class="pb-label"><?= esc(t('master.brand_label')) ?></label>
          <input type="text" id="nv-brand" name="brand" class="pb-input" placeholder="Toyota" required>
        </div>
        <div class="pb-field">
          <label for="nv-model" class="pb-label"><?= esc(t('master.model_label')) ?></label>
          <input type="text" id="nv-model" name="model" class="pb-input" placeholder="Innova Reborn 2.4 AT" required>
        </div>
      </div>
      <div class="pb-form-grid pb-form-grid-3">
        <div class="pb-field">
          <label for="nv-year" class="pb-label"><?= esc(t('master.year_label')) ?></label>
          <input type="text" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" id="nv-year" name="year" class="pb-input pb-mono" value="<?= date('Y') ?>" required>
        </div>
        <div class="pb-field">
          <label for="nv-tr" class="pb-label"><?= esc(t('master.transmission_label')) ?></label>
          <select id="nv-tr" name="transmission" class="pb-select">
            <option value="MANUAL"><?= esc(status_label('MANUAL')) ?></option>
            <option value="AUTOMATIC"><?= esc(status_label('AUTOMATIC')) ?></option>
          </select>
        </div>
        <div class="pb-field">
          <label for="nv-fuel" class="pb-label"><?= esc(t('master.fuel_type_label')) ?></label>
          <select id="nv-fuel" name="fuel_type" class="pb-select">
            <option value="BENSIN"><?= esc(status_label('BENSIN')) ?></option>
            <option value="DIESEL"><?= esc(status_label('DIESEL')) ?></option>
          </select>
        </div>
      </div>
      <div class="pb-field">
        <label for="nv-odo" class="pb-label"><?= esc(t('master.init_odo_label')) ?></label>
        <input type="text" inputmode="numeric" data-num id="nv-odo" name="current_odometer" class="pb-input pb-mono" value="0" required>
      </div>
    </div>
    <div class="pb-dialog-foot">
      <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
      <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('master.register_vehicle_btn')) ?></button>
    </div>
  </form>
</dialog>
<?php endif; ?>

<?= $this->endSection() ?>
