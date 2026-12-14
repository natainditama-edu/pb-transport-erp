<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('search.title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('search.subtitle', [$searchQuery ?: t('search.empty_kw')])) ?></p>
  </div>
</div>

<div class="pb-card" style="margin-bottom: 20px;">
  <form action="<?= base_url('search') ?>" method="get" style="display: flex; flex-wrap: wrap; gap: 10px;">
    <div style="flex: 1 1 260px;">
      <label for="search-page-input" class="sr-only"><?= esc(t('nav.global_search_label')) ?></label>
      <input type="search" id="search-page-input" name="q" class="pb-input" value="<?= esc($searchQuery) ?>" placeholder="<?= esc(t('search.input_ph')) ?>">
    </div>
    <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('search.search_btn')) ?></button>
  </form>
</div>

<?php if ($searchQuery === ''): ?>
  <div class="pb-state-box">
    <h2><?= esc(t('search.prompt_title')) ?></h2>
    <p><?= esc(t('search.prompt_desc')) ?></p>
  </div>
<?php elseif (empty($orders) && empty($vehicles) && empty($customers)): ?>
  <div class="pb-state-box">
    <h2><?= esc(t('search.not_found_title')) ?></h2>
    <p><?= esc(t('search.not_found_desc', [$searchQuery])) ?></p>
    <?php if (can('sales.view')): ?>
      <a href="<?= base_url('sales/orders') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('dashboard.all_orders')) ?></a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div style="display: grid; gap: 20px;">
    <?php if (! empty($orders)): ?>
      <section class="pb-card">
        <div class="pb-card-head"><h2 id="res-orders"><?= esc(t('nav.orders')) ?> (<?= count($orders) ?>)</h2></div>
        <div class="pb-table-wrap">
          <table class="pb-table">
            <thead>
              <tr>
                <th><?= esc(t('sales.col_contract_no')) ?></th>
                <th><?= esc(t('sales.col_customer')) ?></th>
                <th><?= esc(t('sales.start_label')) ?></th>
                <th><?= esc(t('common.amount')) ?></th>
                <th><?= esc(t('common.status')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $o): ?>
                <tr>
                  <td><a href="<?= base_url('sales/orders/show/' . $o['id']) ?>" class="pb-mono pb-strong" style="color: var(--pb-text);"><?= esc($o['order_number']) ?></a></td>
                  <td><?= esc($o['customer_name']) ?></td>
                  <td><?= date('d/m/Y H:i', strtotime((string) $o['start_datetime'])) ?></td>
                  <td class="pb-price">Rp <?= number_format((float) $o['total_amount'], 0, ',', '.') ?></td>
                  <td><span class="pb-badge"><?= esc(status_label((string) $o['status'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>

    <?php if (! empty($vehicles)): ?>
      <section class="pb-card">
        <div class="pb-card-head"><h2 id="res-vehicles"><?= esc(t('nav.vehicles')) ?> (<?= count($vehicles) ?>)</h2></div>
        <div class="pb-table-wrap">
          <table class="pb-table">
            <thead>
              <tr>
                <th><?= esc(t('sales.col_plate')) ?></th>
                <th><?= esc(t('common.units')) ?></th>
                <th><?= esc(t('sales.category_label')) ?></th>
                <th>Odometer</th>
                <th><?= esc(t('common.status')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($vehicles as $v): ?>
                <tr>
                  <td><span class="pb-plate"><?= esc($v['police_number']) ?></span></td>
                  <td><?= esc($v['brand'] . ' ' . $v['model']) ?></td>
                  <td><?= esc($v['category_name']) ?></td>
                  <td class="pb-mono"><?= number_format((int) $v['current_odometer'], 0, ',', '.') ?> KM</td>
                  <td><span class="pb-badge"><?= esc(status_label((string) $v['status'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>

    <?php if (! empty($customers)): ?>
      <section class="pb-card">
        <div class="pb-card-head"><h2 id="res-customers"><?= esc(t('nav.customers')) ?> (<?= count($customers) ?>)</h2></div>
        <div class="pb-table-wrap">
          <table class="pb-table">
            <thead>
              <tr>
                <th><?= esc(t('accounting.col_code')) ?></th>
                <th><?= esc(t('sales.col_customer')) ?></th>
                <th>WhatsApp</th>
                <th><?= esc(t('sales.identity_label')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($customers as $c): ?>
                <tr>
                  <td class="pb-mono"><?= esc($c['customer_code']) ?></td>
                  <td><?= esc($c['name']) ?></td>
                  <td><?= esc($c['phone']) ?></td>
                  <td class="pb-mono"><?= esc($c['identity_number']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
