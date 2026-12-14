<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('procurement.title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('procurement.subtitle')) ?></p>
  </div>
</div>

<div class="pb-filter-bar" role="group" aria-label="<?= esc(t('common.filter')) ?>">
  <a href="<?= base_url('procurement/orders') ?>" class="pb-chip <?= $selectedStatus === '' ? 'is-active' : '' ?>"><?= esc(t('common.all')) ?></a>
  <?php foreach (['Draft', 'Approved', 'UnitReceived', 'Closed'] as $stKey): ?>
    <a href="<?= base_url('procurement/orders?status=' . $stKey) ?>" class="pb-chip <?= $selectedStatus === $stKey ? 'is-active' : '' ?>"><?= esc(status_label($stKey)) ?></a>
  <?php endforeach; ?>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('procurement.title')) ?>">
  <?php if (empty($pos)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('procurement.empty_title')) ?></h2>
      <p><?= esc(t('procurement.empty_desc')) ?></p>
      <?php if (can('sales.create')): ?>
        <a href="<?= base_url('sales/orders/create') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('dashboard.cta_create_order')) ?></a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('procurement.search_po')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('procurement.col_po_no')) ?></th>
            <th><?= esc(t('procurement.col_trigger_contract')) ?></th>
            <th><?= esc(t('procurement.col_vendor')) ?></th>
            <th><?= esc(t('procurement.col_borrow_period')) ?></th>
            <th><?= esc(t('procurement.col_partner_cost')) ?></th>
            <th><?= esc(t('common.status')) ?></th>
            <th data-nosort><?= esc(t('common.actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pos as $p): ?>
            <?php
              $st = (string) $p['status'];
              $bCls = match ($st) {
                  'UnitReceived', 'Closed' => 'pb-badge-success',
                  'Approved'               => 'pb-badge-promo',
                  default                  => 'pb-badge-warning',
              };
            ?>
            <tr>
              <td data-sort-value="<?= (int) $p['id'] ?>">
                <a href="<?= base_url('procurement/orders/show/' . $p['id']) ?>" class="pb-mono pb-link-strong"><?= esc($p['po_number']) ?></a>
              </td>
              <td>
                <a href="<?= base_url('sales/orders/show/' . $p['rental_order_id']) ?>" class="pb-mono pb-muted"><?= esc($p['order_number']) ?></a>
              </td>
              <td>
                <div class="pb-strong"><?= esc($p['vendor_name']) ?></div>
                <div class="pb-muted text-xs"><?= esc($p['contact_person']) ?> · <?= esc($p['phone_number']) ?></div>
              </td>
              <td><?= date('d/m/Y', strtotime((string) $p['start_datetime'])) ?> <?= esc(t('common.to')) ?> <?= date('d/m/Y', strtotime((string) $p['end_datetime'])) ?></td>
              <td class="pb-price" data-sort-value="<?= (float) $p['total_cost'] ?>">Rp <?= number_format((float) $p['total_cost'], 0, ',', '.') ?></td>
              <td><span class="pb-badge <?= $bCls ?>"><?= esc(status_label($st)) ?></span></td>
              <td><a href="<?= base_url('procurement/orders/show/' . $p['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('common.detail')) ?></a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
