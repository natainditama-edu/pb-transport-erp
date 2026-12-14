<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$fullName  = (string) session()->get('full_name');
$parts     = explode(' ', $fullName);
$shortName = trim(($parts[0] ?? '') . ' ' . ($parts[1] ?? ''));
$bothCharts = $showFinance && $showFleet;
?>

<section class="pb-dark-band" aria-labelledby="dash-heading">
  <div class="pb-band-row">
    <div>
      <h1 id="dash-heading"><?= esc(t('dashboard.greeting', [$shortName])) ?></h1>
      <p class="pb-band-text"><?= esc($roleHeadline) ?></p>
      <?php if ($showFleet && ! empty($fleetStats)): ?>
        <p class="pb-band-text">
          <?= esc(t('dashboard.fleet_inline_summary', [
              (int) $fleetStats['available'],
              (int) $fleetStats['total'],
              (int) $driversAvailable,
              (int) $driversTotal,
          ])) ?>
        </p>
      <?php endif; ?>
    </div>
    <div class="pb-page-actions">
      <?php if (can('sales.create')): ?>
        <a href="<?= base_url('sales/orders/create') ?>" class="pb-btn pb-btn-primary"><?= esc(t('dashboard.cta_create_order')) ?></a>
      <?php endif; ?>
      <?php if (can('finance.verify_dp')): ?>
        <a href="<?= base_url('finance/dp') ?>" class="pb-btn pb-btn-primary"><?= esc(t('dashboard.cta_verify_dp')) ?></a>
      <?php endif; ?>
      <?php if (can('fleet.view') && ! can('sales.create')): ?>
        <a href="<?= base_url('fleet/dispatches') ?>" class="pb-btn pb-btn-primary"><?= esc(t('dashboard.cta_open_spk')) ?></a>
      <?php endif; ?>
      <?php if (can('calendar.view')): ?>
        <a href="<?= base_url('calendar') ?>" class="pb-btn pb-btn-on-dark"><?= esc(t('dashboard.cta_open_calendar')) ?></a>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($showAlerts && ! empty($maintenanceAlerts)): ?>
  <div class="pb-alert pb-alert-warning" role="region" aria-label="<?= esc(t('fleet.maint_title')) ?>">
    <div>
      <strong><?= esc(t('dashboard.service_alert_title')) ?></strong>
      <?php foreach ($maintenanceAlerts as $idx => $al): ?>
        <?= $idx > 0 ? ', ' : ' ' ?><span class="pb-mono"><?= esc($al['police_number']) ?></span> (<?= number_format((int) $al['km_accumulated'], 0, ',', '.') ?> KM)
      <?php endforeach; ?>
    </div>
    <a href="<?= base_url('fleet/maintenance') ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('dashboard.open_service')) ?></a>
  </div>
<?php endif; ?>

<div class="pb-kpi-grid">
  <?php if ($showFinance): ?>
    <div class="pb-kpi-card">
      <div class="pb-label-upper"><?= esc(t('dashboard.kpi_cash_bank')) ?></div>
      <div class="pb-kpi-value">Rp <?= number_format((float) $cashAndBank, 0, ',', '.') ?></div>
    </div>
    <div class="pb-kpi-card">
      <div class="pb-label-upper"><?= esc(t('dashboard.kpi_open_ar')) ?></div>
      <div class="pb-kpi-value pb-text-error">Rp <?= number_format((float) $openReceivables, 0, ',', '.') ?></div>
    </div>
    <div class="pb-kpi-card">
      <div class="pb-label-upper"><?= esc(t('dashboard.kpi_open_ap')) ?></div>
      <div class="pb-kpi-value">Rp <?= number_format((float) $openPayables, 0, ',', '.') ?></div>
    </div>
    <div class="pb-kpi-card">
      <div class="pb-label-upper"><?= esc(t('dashboard.kpi_net_profit')) ?></div>
      <div class="pb-kpi-value pb-text-success">Rp <?= number_format((float) ($netMargin ?? 0), 0, ',', '.') ?></div>
    </div>
  <?php else: ?>
    <div class="pb-kpi-card">
      <div class="pb-label-upper"><?= esc(t('dashboard.kpi_fleet_ready')) ?></div>
      <div class="pb-kpi-value pb-text-success"><?= (int) $fleetStats['available'] ?> / <?= (int) $fleetStats['total'] ?></div>
    </div>
    <div class="pb-kpi-card">
      <div class="pb-label-upper"><?= esc(t('dashboard.kpi_active_trips')) ?></div>
      <div class="pb-kpi-value"><?= (int) $activeTripsCount ?></div>
    </div>
    <div class="pb-kpi-card">
      <div class="pb-label-upper"><?= esc(t('dashboard.kpi_pending_dp')) ?></div>
      <div class="pb-kpi-value"><?= (int) $pendingDpCount ?></div>
    </div>
    <div class="pb-kpi-card">
      <div class="pb-label-upper"><?= esc(t('dashboard.kpi_drivers_ready')) ?></div>
      <div class="pb-kpi-value"><?= (int) $driversAvailable ?> / <?= (int) $driversTotal ?></div>
    </div>
  <?php endif; ?>
</div>

<?php if ($showFinance || $showFleet): ?>
  <div class="<?= $bothCharts ? 'pb-grid-2' : 'pb-stack' ?>" style="margin-bottom: 1.25rem;">
    <?php if ($showFinance): ?>
      <section class="pb-card pb-card-elevated" aria-labelledby="chart-fin-heading">
        <div class="pb-card-head">
          <div>
            <h2 id="chart-fin-heading"><?= esc(t('dashboard.chart_finance_title')) ?></h2>
            <p class="pb-muted pb-text-xs"><?= esc(t('dashboard.chart_finance_sub')) ?></p>
          </div>
          <?php if (can('accounting.view')): ?>
            <a href="<?= base_url('accounting/reports') ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('dashboard.open_reports')) ?></a>
          <?php endif; ?>
        </div>
        <div class="pb-chart-box">
          <canvas id="pb-chart-finance" aria-label="<?= esc(t('dashboard.chart_finance_title')) ?>" role="img"></canvas>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($showFleet): ?>
      <section class="pb-card pb-card-elevated" aria-labelledby="chart-fleet-heading">
        <div class="pb-card-head">
          <div>
            <h2 id="chart-fleet-heading"><?= esc(t('dashboard.chart_fleet_title')) ?></h2>
            <p class="pb-muted pb-text-xs"><?= esc(t('dashboard.chart_fleet_sub')) ?></p>
          </div>
          <?php if (can('availability.view')): ?>
            <a href="<?= base_url('sales/availability') ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('nav.availability')) ?></a>
          <?php endif; ?>
        </div>
        <div class="pb-chart-box">
          <canvas id="pb-chart-fleet" aria-label="<?= esc(t('dashboard.chart_fleet_title')) ?>" role="img"></canvas>
        </div>
      </section>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="pb-split">
  <section class="pb-card pb-card-elevated" aria-labelledby="queue-heading">
    <div class="pb-card-head">
      <div>
        <h2 id="queue-heading"><?= esc(t('dashboard.queue_title')) ?></h2>
        <p class="pb-muted pb-text-xs"><?= esc(t('dashboard.queue_sub')) ?></p>
      </div>
      <?php if (can('sales.view')): ?>
        <a href="<?= base_url('sales/orders') ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('dashboard.all_orders')) ?></a>
      <?php endif; ?>
    </div>

    <?php if (empty($actionOrders)): ?>
      <div class="pb-state-box">
        <h3><?= esc(t('dashboard.queue_empty_title')) ?></h3>
        <p><?= esc(t('dashboard.queue_empty_desc')) ?></p>
      </div>
    <?php else: ?>
      <div class="pb-table-wrap">
        <table class="pb-table">
          <thead>
            <tr>
              <th><?= esc(t('dashboard.col_contract')) ?></th>
              <th><?= esc(t('dashboard.col_customer')) ?></th>
              <th><?= esc(t('common.status')) ?></th>
              <th><?= esc(t('dashboard.col_follow_up')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($actionOrders as $ro): ?>
              <?php
                $status = (string) $ro['status'];
                $badgeClass = match ($status) {
                    'Confirmed', 'Closed' => 'pb-badge-success',
                    'InTrip', 'Returned'  => 'pb-badge-promo',
                    default               => 'pb-badge-warning',
                };
              ?>
              <tr>
                <td>
                  <?php if (can('sales.view')): ?>
                    <a href="<?= base_url('sales/orders/show/' . $ro['id']) ?>" class="pb-mono pb-link-strong"><?= esc($ro['order_number']) ?></a>
                  <?php else: ?>
                    <span class="pb-mono pb-link-strong"><?= esc($ro['order_number']) ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="pb-strong"><?= esc($ro['customer_name']) ?></div>
                  <div class="pb-muted pb-text-xs"><?= date('d/m/Y', strtotime((string) $ro['start_datetime'])) ?> <?= esc(t('common.to')) ?> <?= date('d/m/Y', strtotime((string) $ro['end_datetime'])) ?></div>
                </td>
                <td><span class="pb-badge <?= $badgeClass ?>"><?= esc(status_label($status)) ?></span></td>
                <td>
                  <?php if (in_array($status, ['Draft', 'Reserved'], true) && can('finance.verify_dp')): ?>
                    <a href="<?= base_url('finance/dp') ?>" class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('dashboard.act_verify_dp')) ?></a>
                  <?php elseif ($status === 'Confirmed' && empty($ro['dispatch_id']) && can('fleet.dispatch')): ?>
                    <a href="<?= base_url('fleet/dispatches/create/' . $ro['id']) ?>" class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('dashboard.act_issue_spk')) ?></a>
                  <?php elseif (! empty($ro['dispatch_id']) && $ro['dispatch_status'] === 'Issued' && can('fleet.return')): ?>
                    <a href="<?= base_url('fleet/checklists/create/' . $ro['dispatch_id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('dashboard.act_record_return')) ?></a>
                  <?php elseif ($status === 'Returned' && empty($ro['invoice_id']) && can('finance.invoice')): ?>
                    <a href="<?= base_url('finance/invoices/create/' . $ro['id']) ?>" class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('dashboard.act_create_invoice')) ?></a>
                  <?php elseif (! empty($ro['invoice_id']) && $ro['invoice_status'] !== 'Paid' && can('finance.pay_invoice')): ?>
                    <a href="<?= base_url('finance/invoices/show/' . $ro['invoice_id']) ?>" class="pb-btn pb-btn-success pb-btn-sm"><?= esc(t('dashboard.act_pay_invoice')) ?></a>
                  <?php elseif (can('sales.view')): ?>
                    <a href="<?= base_url('sales/orders/show/' . $ro['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('common.open_detail')) ?></a>
                  <?php else: ?>
                    <span class="pb-muted pb-text-xs"><?= esc(t('common.waiting_other_role')) ?></span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <div class="pb-stack">
    <?php if ($showFinance): ?>
      <section class="pb-card" aria-labelledby="fin-summary-heading">
        <div class="pb-card-head">
          <h2 id="fin-summary-heading"><?= esc(t('dashboard.finance_card_title')) ?></h2>
          <?php if (can('accounting.view')): ?>
            <a href="<?= base_url('accounting/coa') ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('nav.coa')) ?></a>
          <?php endif; ?>
        </div>
        <div class="pb-kv-list">
          <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('dashboard.kpi_cash_bank')) ?></span><span class="pb-price">Rp <?= number_format((float) $cashAndBank, 0, ',', '.') ?></span></div>
          <?php if ($netMargin !== null): ?>
            <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('dashboard.kpi_net_profit')) ?></span><span class="pb-price pb-text-success">Rp <?= number_format((float) $netMargin, 0, ',', '.') ?></span></div>
          <?php endif; ?>
          <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('dashboard.kpi_open_ar')) ?></span><span class="pb-price">Rp <?= number_format((float) $openReceivables, 0, ',', '.') ?></span></div>
          <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('dashboard.kpi_open_ap')) ?></span><span class="pb-price">Rp <?= number_format((float) $openPayables, 0, ',', '.') ?></span></div>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($showFleet): ?>
      <section class="pb-card pb-card-surface" aria-labelledby="fleet-summary-heading">
        <div class="pb-card-head">
          <h2 id="fleet-summary-heading"><?= esc(t('dashboard.fleet_card_title')) ?></h2>
          <?php if (can('master.vehicles.view')): ?>
            <a href="<?= base_url('master/vehicles') ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('dashboard.manage_units')) ?></a>
          <?php endif; ?>
        </div>
        <div class="pb-kv-list">
          <?php foreach ($byCategory as $catName => $counts): ?>
            <div class="pb-kv-row">
              <span class="pb-strong"><?= esc($catName) ?></span>
              <span class="pb-badge <?= $counts['ready'] > 0 ? 'pb-badge-success' : 'pb-badge-warning' ?>"><?= esc(t('dashboard.ready_of_total', [(int) $counts['ready'], (int) $counts['total']])) ?></span>
            </div>
          <?php endforeach; ?>
          <div class="pb-kv-row">
            <span class="pb-muted"><?= esc(t('dashboard.status_breakdown_lbl')) ?></span>
            <span class="pb-strong"><?= esc(t('dashboard.status_breakdown_val', [(int) $fleetStats['in_trip'], (int) $fleetStats['reserved'], (int) $fleetStats['maintenance']])) ?></span>
          </div>
        </div>
      </section>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.min.js') ?>" defer></script>
<script nonce="<?= esc(csp_nonce()) ?>">
document.addEventListener('DOMContentLoaded', function () {
  if (typeof window.Chart !== 'function') return;

  var finCanvas = document.getElementById('pb-chart-finance');
  if (finCanvas) {
    var finData = <?= json_encode($financeChart, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    new window.Chart(finCanvas, {
      type: 'bar',
      data: {
        labels: finData.labels,
        datasets: [
          {
            label: <?= json_encode(t('dashboard.series_revenue')) ?>,
            data: finData.revenue,
            backgroundColor: '#006E04',
            borderRadius: 6
          },
          {
            label: <?= json_encode(t('dashboard.series_expense')) ?>,
            data: finData.expense,
            backgroundColor: '#E31E24',
            borderRadius: 6
          },
          {
            type: 'line',
            label: <?= json_encode(t('dashboard.series_net')) ?>,
            data: finData.net,
            borderColor: '#0B0B0B',
            backgroundColor: '#FDB913',
            borderWidth: 2.5,
            tension: 0.25,
            pointRadius: 4
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 12, font: { family: 'DM Sans', size: 12 } } }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: function (val) {
                return 'Rp ' + Number(val).toLocaleString('id-ID');
              }
            }
          }
        }
      }
    });
  }

  var fleetCanvas = document.getElementById('pb-chart-fleet');
  if (fleetCanvas) {
    var flData = <?= json_encode($fleetChart, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    new window.Chart(fleetCanvas, {
      type: 'bar',
      data: {
        labels: flData.labels,
        datasets: [
          {
            label: <?= json_encode(t('dashboard.series_ready')) ?>,
            data: flData.ready,
            backgroundColor: '#006E04',
            borderRadius: 6
          },
          {
            label: <?= json_encode(t('dashboard.series_busy')) ?>,
            data: flData.busy,
            backgroundColor: '#F26B21',
            borderRadius: 6
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 12, font: { family: 'DM Sans', size: 12 } } }
        },
        scales: {
          x: { stacked: true },
          y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } }
        }
      }
    });
  }
});
</script>
<?= $this->endSection() ?>
