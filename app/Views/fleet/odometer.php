<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('fleet.odo_log_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('fleet.odo_log_sub')) ?></p>
  </div>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('fleet.odo_log_title')) ?>">
  <?php if (empty($logs)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('fleet.empty_odo_title')) ?></h2>
      <p><?= esc(t('fleet.empty_odo_desc')) ?></p>
      <a href="<?= base_url('fleet/dispatches') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('nav.dispatches')) ?></a>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('fleet.search_odo')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('fleet.col_recorded_at')) ?></th>
            <th><?= esc(t('sales.col_spk_no')) ?></th>
            <th><?= esc(t('common.units')) ?></th>
            <th><?= esc(t('fleet.col_start_km')) ?></th>
            <th><?= esc(t('fleet.col_end_km')) ?></th>
            <th><?= esc(t('fleet.col_trip_diff')) ?></th>
            <th><?= esc(t('fleet.col_officer')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td data-sort-value="<?= (int) $l['id'] ?>"><?= date('d/m/Y H:i', strtotime((string) $l['logged_at'])) ?></td>
              <td class="pb-mono"><?= esc($l['dispatch_number']) ?></td>
              <td>
                <span class="pb-plate"><?= esc($l['police_number']) ?></span>
                <span class="pb-muted text-xs" style="margin-left: 6px;"><?= esc($l['model']) ?></span>
              </td>
              <td class="pb-mono"><?= number_format((int) $l['previous_km'], 0, ',', '.') ?> KM</td>
              <td class="pb-mono pb-strong"><?= number_format((int) $l['current_km'], 0, ',', '.') ?> KM</td>
              <td class="pb-mono pb-strong" style="color: var(--pb-red);" data-sort-value="<?= (int) $l['trip_km'] ?>">
                +<?= number_format((int) $l['trip_km'], 0, ',', '.') ?> KM
              </td>
              <td><?= esc($l['recorder_name']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
