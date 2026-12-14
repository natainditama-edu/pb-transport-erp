<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('fleet.dispatches_title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('fleet.dispatches_sub')) ?></p>
  </div>
</div>

<div class="pb-filter-chips" role="group" aria-label="<?= esc(t('common.filter')) ?>">
  <a href="<?= base_url('fleet/dispatches') ?>" class="pb-chip <?= $selectedStatus === '' ? 'is-active' : '' ?>"><?= esc(t('common.all')) ?></a>
  <a href="<?= base_url('fleet/dispatches?status=Issued') ?>" class="pb-chip <?= $selectedStatus === 'Issued' ? 'is-active' : '' ?>"><?= esc(status_label('Issued')) ?></a>
  <a href="<?= base_url('fleet/dispatches?status=Completed') ?>" class="pb-chip <?= $selectedStatus === 'Completed' ? 'is-active' : '' ?>"><?= esc(status_label('Completed')) ?></a>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('fleet.dispatches_title')) ?>">
  <?php if (empty($dispatches)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('fleet.empty_spk_title')) ?></h2>
      <p><?= esc(t('fleet.empty_spk_desc')) ?></p>
      <?php if (can('sales.view')): ?>
        <a href="<?= base_url('sales/orders?status=Confirmed') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('fleet.view_confirmed_orders')) ?></a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('fleet.search_spk')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('sales.col_spk_no')) ?></th>
            <th><?= esc(t('dashboard.col_contract')) ?></th>
            <th><?= esc(t('fleet.col_unit_driver')) ?></th>
            <th><?= esc(t('sales.col_cash_advance')) ?></th>
            <th><?= esc(t('fleet.col_departure')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
            <th data-nosort><?= esc(t('common.actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dispatches as $d): ?>
            <?php $cashTotal = (float) $d['fuel_allowance'] + (float) $d['toll_parking_allowance']; ?>
            <tr>
              <td data-sort-value="<?= (int) $d['id'] ?>">
                <a href="<?= base_url('fleet/dispatches/show/' . $d['id']) ?>" class="pb-mono pb-strong" style="color: var(--pb-text);">
                  <?= esc($d['dispatch_number']) ?>
                </a>
              </td>
              <td>
                <?php if (can('sales.view')): ?>
                  <a href="<?= base_url('sales/orders/show/' . $d['rental_order_id']) ?>" class="pb-mono" style="color: var(--pb-text-secondary);">
                    <?= esc($d['order_number']) ?>
                  </a>
                <?php else: ?>
                  <span class="pb-mono pb-muted"><?= esc($d['order_number']) ?></span>
                <?php endif; ?>
              </td>
              <td>
                <span class="pb-plate"><?= esc($d['police_number']) ?></span>
                <div class="text-xs pb-strong" style="margin-top: 4px;">
                  <?= esc($d['driver_name'] ?: status_label('LEPAS_KUNCI')) ?>
                </div>
              </td>
              <td class="pb-price" data-sort-value="<?= $cashTotal ?>">Rp <?= number_format($cashTotal, 0, ',', '.') ?></td>
              <td><?= date('d/m/Y H:i', strtotime((string) $d['departure_datetime'])) ?></td>
              <td>
                <span class="pb-badge <?= $d['status'] === 'Completed' ? 'pb-badge-success' : 'pb-badge-promo' ?>">
                  <?= esc(status_label((string) $d['status'])) ?>
                </span>
              </td>
              <td>
                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                  <?php if ($d['status'] === 'Issued' && can('fleet.return')): ?>
                    <a href="<?= base_url('fleet/checklists/create/' . $d['id']) ?>" class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('dashboard.act_record_return')) ?></a>
                  <?php endif; ?>
                  <a href="<?= base_url('fleet/dispatches/show/' . $d['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('common.detail')) ?></a>
                  <a href="<?= base_url('fleet/dispatches/print/' . $d['id']) ?>" target="_blank" rel="noopener" class="pb-btn pb-btn-secondary pb-btn-sm" aria-label="<?= esc(t('common.print') . ' ' . $d['dispatch_number']) ?>"><?= esc(t('common.print')) ?></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
