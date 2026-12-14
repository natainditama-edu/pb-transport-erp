<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $dispatch
 * @var list<array<string, mixed>> $checklists
 */
?>

<?= $this->section('content') ?>

<?php $totalCash = (float) $dispatch['operational_allowance']; ?>

<div class="pb-page-head">
  <div>
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
      <h1 class="pb-mono"><?= esc($dispatch['dispatch_number']) ?></h1>
      <span class="pb-plate"><?= esc($dispatch['police_number']) ?></span>
      <span class="pb-badge <?= $dispatch['status'] === 'COMPLETED' ? 'pb-badge-success' : 'pb-badge-promo' ?>">
        <?= esc(status_label((string) $dispatch['status'])) ?>
      </span>
    </div>
    <p class="pb-page-subtitle">
      <?= esc(t('dashboard.col_contract')) ?>:
      <?php if (can('sales.view')): ?>
        <a href="<?= base_url('sales/orders/show/' . $dispatch['rental_order_id']) ?>" class="pb-mono pb-strong" style="color: var(--pb-text);"><?= esc($dispatch['order_number']) ?></a>
      <?php else: ?>
        <span class="pb-mono pb-strong"><?= esc($dispatch['order_number']) ?></span>
      <?php endif; ?>
      · <?= esc(t('fleet.col_departure')) ?>: <?= date('d/m/Y H:i', strtotime((string) $dispatch['departure_datetime'])) ?> WITA
      <?php if (! empty($dispatch['return_datetime'])): ?>
        · <?= esc(t('fleet.returned_at')) ?>: <?= date('d/m/Y H:i', strtotime((string) $dispatch['return_datetime'])) ?> WITA
      <?php endif; ?>
    </p>
  </div>

  <div class="pb-page-actions">
    <?php if ($dispatch['status'] === 'ISSUED' && can('fleet.return')): ?>
      <a href="<?= base_url('fleet/checklists/create/' . $dispatch['id']) ?>" class="pb-btn pb-btn-primary"><?= esc(t('dashboard.act_record_return')) ?></a>
    <?php endif; ?>
    <a href="<?= base_url('fleet/dispatches/print/' . $dispatch['id']) ?>" target="_blank" rel="noopener" class="pb-btn pb-btn-secondary"><?= esc(t('common.print')) ?></a>
    <a href="<?= base_url('fleet/dispatches') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
  </div>
</div>

<div class="pb-split">
  <section class="pb-card pb-card-elevated" aria-labelledby="chk-list-title">
    <div class="pb-card-head">
      <h2 id="chk-list-title"><?= esc(t('fleet.inspection_history')) ?></h2>
    </div>
    <?php if (empty($checklists)): ?>
      <div class="pb-state-box">
        <h3><?= esc(t('fleet.empty_chk_title')) ?></h3>
        <p><?= esc(t('fleet.empty_chk_desc')) ?></p>
      </div>
    <?php else: ?>
      <div class="pb-table-wrap">
        <table class="pb-table">
          <thead>
            <tr>
              <th><?= esc(t('fleet.col_stage')) ?></th>
              <th>Odometer</th>
              <th><?= esc(t('fleet.col_fuel')) ?></th>
              <th><?= esc(t('fleet.col_body_notes')) ?></th>
              <th><?= esc(t('fleet.col_time')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($checklists as $chk): ?>
              <tr>
                <td>
                  <span class="pb-badge <?= $chk['checklist_type'] === 'RETURN' ? 'pb-badge-success' : 'pb-badge-promo' ?>">
                    <?= esc(status_label((string) $chk['checklist_type'])) ?>
                  </span>
                </td>
                <td class="pb-mono pb-strong"><?= number_format((int) $chk['odometer_reading'], 0, ',', '.') ?> KM</td>
                <td><?= esc(status_label((string) $chk['fuel_level'])) ?></td>
                <td><?= esc($chk['body_condition_notes']) ?></td>
                <td>
                  <div><?= date('d/m/Y H:i', strtotime((string) $chk['inspected_at'])) ?></div>
                  <div class="pb-muted text-xs"><?= esc($chk['inspector_name']) ?></div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <aside class="pb-card pb-card-surface" aria-labelledby="spk-side-title">
    <div class="pb-card-head">
      <h2 id="spk-side-title"><?= esc(t('fleet.crew_kasbon_title')) ?></h2>
    </div>
    <div class="pb-kv-list">
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('fleet.unit_dispatched_label')) ?></span><strong><?= esc($dispatch['brand'] . ' ' . $dispatch['model']) ?></strong></div>
      <div class="pb-kv-row">
        <span class="pb-muted"><?= esc(t('sales.col_driver')) ?></span>
        <strong>
          <?= esc($dispatch['driver_name'] ?: status_label('SELF_DRIVE')) ?>
          <?php if (! empty($dispatch['driver_type'])): ?>
            (<?= esc(status_label((string) $dispatch['driver_type'])) ?>)
          <?php endif; ?>
        </strong>
      </div>
      <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('fleet.driver_contact')) ?></span><span><?= esc($dispatch['driver_phone'] ?: '-') ?></span></div>
      <div class="pb-kv-row"><span class="pb-strong"><?= esc(t('fleet.op_allowance_label')) ?></span><span class="pb-price text-lg">Rp <?= number_format($totalCash, 0, ',', '.') ?></span></div>
    </div>
  </aside>
</div>

<?= $this->endSection() ?>