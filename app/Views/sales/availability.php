<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$availableCount = count(array_filter($vehicles, static fn(array $v): bool => (bool) $v['is_available']));
$busyCount = count($vehicles) - $availableCount;
?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('sales.avail_title')) ?></h1>
    <p class="pb-page-subtitle">
      <?= esc(t('sales.avail_sub', [$availableCount, $busyCount])) ?>
    </p>
  </div>
  <?php if (can('sales.create')): ?>
    <div class="pb-page-actions">
      <a href="<?= base_url('sales/orders/create') ?>" class="pb-btn pb-btn-primary"><?= esc(t('dashboard.cta_create_order')) ?></a>
    </div>
  <?php endif; ?>
</div>

<section class="pb-card pb-card-surface" style="margin-bottom: 1.25rem;" aria-label="<?= esc(t('common.filter')) ?>">
  <form action="<?= base_url('sales/availability') ?>" method="get" class="pb-form-grid pb-form-grid-3" style="align-items: end;">
    <div class="pb-field">
      <label for="avail-start" class="pb-label"><?= esc(t('sales.start_date_label')) ?></label>
      <input type="text" id="avail-start" name="start_date" class="pb-input" data-datepicker value="<?= esc($startDate) ?>" required>
    </div>
    <div class="pb-field">
      <label for="avail-end" class="pb-label"><?= esc(t('sales.end_date_label')) ?></label>
      <input type="text" id="avail-end" name="end_date" class="pb-input" data-datepicker value="<?= esc($endDate) ?>" required>
    </div>
    <div style="display: flex; gap: 8px;">
      <button type="submit" class="pb-btn pb-btn-primary" style="flex: 1;"><?= esc(t('sales.check_schedule')) ?></button>
      <a href="<?= base_url('sales/availability') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.reset')) ?></a>
    </div>
  </form>
</section>

<div class="pb-grid-3">
  <?php foreach ($vehicles as $v): ?>
    <article class="pb-card <?= $v['is_available'] ? 'pb-card-elevated' : 'pb-card-surface' ?>">
      <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 10px;">
        <span class="pb-plate"><?= esc($v['police_number']) ?></span>
        <?php if ($v['is_available']): ?>
          <span class="pb-badge pb-badge-success">✓ <?= esc(status_label('AVAILABLE')) ?></span>
        <?php elseif ($v['status'] === 'MAINTENANCE'): ?>
          <span class="pb-badge pb-badge-error">✕ <?= esc(status_label('MAINTENANCE')) ?></span>
        <?php else: ?>
          <span class="pb-badge pb-badge-warning">! <?= esc(status_label('RESERVED')) ?></span>
        <?php endif; ?>
      </div>

      <h2 class="text-base" style="margin-bottom: 4px;"><?= esc($v['brand'] . ' ' . $v['model']) ?> (<?= (int) $v['year'] ?>)</h2>
      <p class="pb-muted text-xs" style="margin-bottom: 12px;">
        <?= esc($v['category_name']) ?> · <?= esc($v['transmission']) ?> · Rp <?= number_format((float) $v['base_daily_rate'], 0, ',', '.') ?><?= esc(t('common.per_day')) ?>
      </p>

      <div style="padding-top: 10px; border-top: 1px solid var(--pb-border); display: flex; justify-content: space-between;" class="text-xs">
        <span class="pb-muted"><?= esc(t('sales.odometer_short')) ?> <strong class="pb-mono pb-strong"><?= number_format((int) $v['current_odometer'], 0, ',', '.') ?> KM</strong></span>
        <span class="pb-strong <?= (int) $v['km_to_service'] <= 500 ? 'pb-text-error' : 'pb-text-success' ?>">
          <?= esc(t('sales.service_in_km', [number_format(max(0, (int) $v['km_to_service']), 0, ',', '.')])) ?>
        </span>
      </div>

      <?php if (! empty($v['conflicts'])): ?>
        <div style="margin-top: 10px; padding: 8px 10px; border-radius: 8px; background: var(--pb-warning-bg); border: 1px solid var(--pb-warning-border); color: var(--pb-warning);" class="text-xs">
          <strong><?= esc(t('sales.bound_to_contract')) ?></strong>
          <?php foreach ($v['conflicts'] as $cf): ?>
            <div>
              <?php if (can('sales.view')): ?>
                <a href="<?= base_url('sales/orders/show/' . $cf['rental_order_id']) ?>" class="pb-mono" style="color: inherit; font-weight: 700;">
                  <?= esc($cf['order_number']) ?>
                </a>
              <?php else: ?>
                <strong class="pb-mono"><?= esc($cf['order_number']) ?></strong>
              <?php endif; ?>
              (<?= esc(status_label((string) $cf['status'])) ?>)
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>

<?= $this->endSection() ?>
