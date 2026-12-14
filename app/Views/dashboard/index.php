<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var bool $showFinance
 * @var bool $showFleet
 * @var bool $showAlerts
 * @var string $roleHeadline
 * @var array<string, int> $fleetStats
 * @var int $driversAvailable
 * @var int $driversTotal
 * @var list<array<string, mixed>> $maintenanceAlerts
 * @var float $cashAndBank
 * @var float $openReceivables
 * @var float $openPayables
 * @var float|null $netMargin
 * @var int $activeTripsCount
 * @var int $pendingDpCount
 * @var list<array<string, mixed>> $actionOrders
 * @var array<string, mixed> $financeChart
 * @var array<string, mixed> $fleetChart
 */
?>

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
        <a href="<?= base_url('sales/orders?status=AWAITING_DP') ?>" class="pb-btn pb-btn-primary"><?= esc(t('dashboard.cta_verify_dp')) ?></a>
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

<section class="pb-card pb-card-elevated" aria-labelledby="queue-heading">
  <div class="pb-card-head">
    <div>
      <h2 id="queue-heading"><?= esc(t('dashboard.queue_title')) ?></h2>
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
              'CONFIRMED', 'CLOSED' => 'pb-badge-success',
              'IN_TRIP', 'RETURNED'  => 'pb-badge-promo',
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
                <?php if (in_array($status, ['DRAFT', 'AWAITING_DP'], true) && can('finance.verify_dp')): ?>
                  <a href="<?= base_url('sales/orders/show/' . $ro['id']) ?>" class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('dashboard.act_verify_dp')) ?></a>
                <?php elseif ($status === 'CONFIRMED' && empty($ro['dispatch_id']) && can('fleet.dispatch')): ?>
                  <a href="<?= base_url('sales/orders/show/' . $ro['id']) ?>" class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('dashboard.act_issue_spk')) ?></a>
                <?php elseif (! empty($ro['dispatch_id']) && $ro['dispatch_status'] === 'ISSUED' && can('fleet.return')): ?>
                  <a href="<?= base_url('sales/orders/show/' . $ro['id']) ?>" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc(t('dashboard.act_record_return')) ?></a>
                <?php elseif ($status === 'RETURNED' && empty($ro['invoice_id']) && can('finance.invoice')): ?>
                  <a href="<?= base_url('sales/orders/show/' . $ro['id']) ?>" class="pb-btn pb-btn-primary pb-btn-sm"><?= esc(t('dashboard.act_create_invoice')) ?></a>
                <?php elseif (! empty($ro['invoice_id']) && $ro['invoice_status'] !== 'PAID' && can('finance.pay_invoice')): ?>
                  <a href="<?= base_url('sales/orders/show/' . $ro['id']) ?>" class="pb-btn pb-btn-success pb-btn-sm"><?= esc(t('dashboard.act_pay_invoice')) ?></a>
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


<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= asset_url('assets/vendor/chartjs/chart.umd.min.js') ?>" defer></script>
<script nonce="<?= esc(csp_nonce()) ?>">
  document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.Chart !== 'function') return;

    function rupiah(val) {
      return 'Rp ' + Number(val).toLocaleString('id-ID');
    }

    var finCanvas = document.getElementById('pb-chart-finance');
    if (finCanvas) {
      var finData = <?= json_encode($financeChart, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
      new window.Chart(finCanvas, {
        type: 'bar',
        data: {
          labels: finData.labels,
          datasets: [{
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
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            tooltip: {
              callbacks: {
                label: function(ctx) {
                  return ctx.dataset.label + ': ' + rupiah(ctx.parsed.y);
                },
                footer: function(items) {
                  return items.length ? <?= json_encode(t('dashboard.series_net')) ?> + ': ' + rupiah(finData.net[items[0].dataIndex]) : '';
                }
              }
            },
            legend: {
              position: 'bottom',
              labels: {
                boxWidth: 12,
                font: {
                  family: 'DM Sans',
                  size: 12
                }
              }
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              ticks: {
                callback: function(val) {
                  return rupiah(val);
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
          datasets: [{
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
            legend: {
              position: 'bottom',
              labels: {
                boxWidth: 12,
                font: {
                  family: 'DM Sans',
                  size: 12
                }
              }
            }
          },
          scales: {
            x: {
              stacked: true
            },
            y: {
              stacked: true,
              beginAtZero: true,
              ticks: {
                stepSize: 1
              }
            }
          }
        }
      });
    }
  });
</script>
<?= $this->endSection() ?>