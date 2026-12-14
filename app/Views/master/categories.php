<?= $this->extend('layouts/main') ?>
<?php
/** @var list<array<string, mixed>> $categories */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('master.categories_title')) ?></h1>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('master/vehicles') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('nav.vehicles')) ?></a>
    <?php if (can('master.vehicles.manage')): ?>
      <button type="button" class="pb-btn pb-btn-primary" data-dialog-open="dialog-add-cat"><?= esc(t('master.add_category_btn')) ?></button>
    <?php endif; ?>
  </div>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('master.categories_title')) ?>">
  <div class="pb-table-wrap">
    <table class="pb-table">
      <thead>
        <tr>
          <th><?= esc(t('master.cat_name_label')) ?></th>
          <th><?= esc(t('master.seat_cap_label')) ?></th>
          <th><?= esc(t('master.base_hourly_label')) ?></th>
          <th><?= esc(t('master.col_internal_units')) ?></th>
          <?php if (can('master.vehicles.manage')): ?><th><?= esc(t('common.actions')) ?></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($categories as $cat): ?>
          <tr>
            <td class="pb-strong"><?= esc($cat['category_name']) ?></td>
            <td><?= (int) $cat['seat_capacity'] ?> <?= esc(t('common.seats')) ?></td>
            <td class="pb-price">Rp <?= number_format((float) $cat['base_hourly_rate'], 0, ',', '.') ?><?= esc(t('common.per_hour')) ?></td>
            <td>
              <span class="pb-badge <?= (int) ($cat['available_units'] ?? 0) > 0 ? 'pb-badge-success' : 'pb-badge-warning' ?>">
                <?= esc(t('dashboard.ready_of_total', [(int) ($cat['available_units'] ?? 0), (int) ($cat['internal_units'] ?? 0)])) ?>
              </span>
            </td>
            <?php if (can('master.vehicles.manage')): ?>
              <td>
                <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-open="dialog-edit-cat-<?= (int) $cat['id'] ?>"><?= esc(t('common.edit')) ?></button>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if (can('master.vehicles.manage')): ?>
  <?php foreach ($categories as $cat): ?>
    <dialog id="dialog-edit-cat-<?= (int) $cat['id'] ?>" class="pb-dialog" aria-labelledby="dlg-ec-title-<?= (int) $cat['id'] ?>">
      <form action="<?= base_url('master/categories/update/' . (int) $cat['id']) ?>" method="post">
        <?= csrf_field() ?>
        <div class="pb-dialog-head">
          <h2 id="dlg-ec-title-<?= (int) $cat['id'] ?>"><?= esc(t('master.edit_category_prefix') . ': ' . $cat['category_name']) ?></h2>
          <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
        </div>
        <div class="pb-dialog-body pb-form-grid">
          <div class="pb-field">
            <label for="ec-name-<?= (int) $cat['id'] ?>" class="pb-label"><?= esc(t('master.cat_name_label')) ?></label>
            <input type="text" id="ec-name-<?= (int) $cat['id'] ?>" name="category_name" class="pb-input" maxlength="50" value="<?= esc($cat['category_name']) ?>" required>
          </div>
          <div class="pb-form-grid pb-form-grid-2">
            <div class="pb-field">
              <label for="ec-seat-<?= (int) $cat['id'] ?>" class="pb-label"><?= esc(t('master.seat_cap_label')) ?></label>
              <input type="text" id="ec-seat-<?= (int) $cat['id'] ?>" name="seat_capacity" class="pb-input" data-num value="<?= (int) $cat['seat_capacity'] ?>" required>
            </div>
            <div class="pb-field">
              <label for="ec-rate-<?= (int) $cat['id'] ?>" class="pb-label"><?= esc(t('master.base_hourly_label')) ?></label>
              <input type="text" id="ec-rate-<?= (int) $cat['id'] ?>" name="base_hourly_rate" class="pb-input" data-currency value="<?= (int) round((float) $cat['base_hourly_rate']) ?>" required>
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

  <dialog id="dialog-add-cat" class="pb-dialog" aria-labelledby="dlg-add-cat-title">
    <form action="<?= base_url('master/categories/store') ?>" method="post">
      <?= csrf_field() ?>
      <div class="pb-dialog-head">
        <h2 id="dlg-add-cat-title"><?= esc(t('master.add_category_title')) ?></h2>
        <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
      </div>
      <div class="pb-dialog-body pb-form-grid">
        <div class="pb-field">
          <label for="nc-cat-name" class="pb-label"><?= esc(t('master.cat_name_label')) ?></label>
          <input type="text" id="nc-cat-name" name="category_name" class="pb-input" maxlength="50" placeholder="<?= esc(t('master.cat_name_ph')) ?>" required>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="nc-seat" class="pb-label"><?= esc(t('master.seat_cap_label')) ?></label>
            <input type="text" id="nc-seat" name="seat_capacity" class="pb-input" data-num value="7" required>
          </div>
          <div class="pb-field">
            <label for="nc-rate" class="pb-label"><?= esc(t('master.base_hourly_label')) ?></label>
            <input type="text" id="nc-rate" name="base_hourly_rate" class="pb-input" data-currency value="150000" required>
          </div>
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
