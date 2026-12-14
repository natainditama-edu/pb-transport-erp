<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var list<array<string, mixed>> $vehicles
 * @var string $startDate
 * @var string $endDate
 */
$availableCount = count(array_filter($vehicles, static fn(array $v): bool => (bool) $v['is_available']));
$busyCount      = count($vehicles) - $availableCount;
?>

<?= $this->section('content') ?>

<?php if (can('calendar.view')): ?>
  <nav class="pb-subnav" aria-label="<?= esc(t('nav.calendar')) ?>">
    <a href="<?= base_url('calendar') ?>" class="pb-chip"><?= esc(t('nav.calendar')) ?></a>
    <a href="<?= base_url('sales/availability') ?>" class="pb-chip" aria-current="page"><?= esc(t('nav.availability')) ?></a>
  </nav>
<?php endif; ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('sales.avail_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('sales.avail_sub', [$availableCount, $busyCount])) ?></p>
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

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('sales.avail_title')) ?>">
  <?php if (empty($vehicles)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('sales.avail_empty_title')) ?></h2>
      <p><?= esc(t('sales.avail_empty_desc')) ?></p>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table>
        <thead>
          <tr>
            <th><?= esc(t('sales.col_plate')) ?></th>
            <th><?= esc(t('sales.col_vehicle')) ?></th>
            <th><?= esc(t('sales.rate_per_hour_label')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($vehicles as $v): ?>
            <tr>
              <td><span class="pb-plate"><?= esc($v['police_number']) ?></span></td>
              <td>
                <div class="pb-strong"><?= esc($v['brand'] . ' ' . $v['model']) ?></div>
                <div class="pb-muted text-xs"><?= esc($v['category_name']) ?></div>
              </td>
              <td data-sort-value="<?= (float) $v['base_hourly_rate'] ?>">Rp <?= number_format((float) $v['base_hourly_rate'], 0, ',', '.') ?></td>
              <td>
                <?php if ($v['is_available']): ?>
                  <span class="pb-badge pb-badge-success"><?= esc(status_label('AVAILABLE')) ?></span>
                <?php elseif ($v['status'] === 'MAINTENANCE'): ?>
                  <span class="pb-badge pb-badge-error"><?= esc(status_label('MAINTENANCE')) ?></span>
                <?php else: ?>
                  <span class="pb-badge pb-badge-warning"><?= esc(status_label('RESERVED')) ?></span>
                <?php endif; ?>
                <?php foreach ($v['conflicts'] ?? [] as $cf): ?>
                  <div class="text-xs" style="margin-top: 4px;">
                    <?php if (can('sales.view')): ?>
                      <a href="<?= base_url('sales/orders/show/' . (int) $cf['rental_order_id']) ?>" class="pb-mono pb-link-strong"><?= esc($cf['order_number']) ?></a>
                    <?php else: ?>
                      <span class="pb-mono"><?= esc($cf['order_number']) ?></span>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
