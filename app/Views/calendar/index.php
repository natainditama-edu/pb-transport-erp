<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('calendar.title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('calendar.subtitle')) ?></p>
  </div>
  <?php if (can('sales.create')): ?>
    <div class="pb-page-actions">
      <a href="<?= base_url('sales/orders/create') ?>" class="pb-btn pb-btn-primary"><?= esc(t('sales.new_contract')) ?></a>
    </div>
  <?php endif; ?>
</div>

<div class="pb-filter-bar" aria-label="<?= esc(t('calendar.title')) ?>">
  <span class="pb-badge pb-badge-success"><?= esc(t('calendar.legend_order')) ?></span>
  <span class="pb-badge" style="background:#0B0B0B; color:#FFFFFF; border-color:#0B0B0B;"><?= esc(t('calendar.legend_spk')) ?></span>
  <span class="pb-badge pb-badge-promo"><?= esc(t('calendar.legend_po')) ?></span>
  <span class="pb-badge pb-badge-error"><?= esc(t('calendar.legend_maint')) ?></span>
  <span class="pb-muted text-xs" style="align-self:center; margin-left:4px;"><?= esc(t('calendar.hint_select_dates')) ?></span>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('calendar.title')) ?>">
  <div id="pb-fullcalendar"></div>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/fullcalendar/index.global.min.js') ?>" defer></script>
<?php if (current_locale() === 'id'): ?>
  <script src="<?= base_url('assets/vendor/fullcalendar/id.global.min.js') ?>" defer></script>
<?php endif; ?>
<script nonce="<?= esc(csp_nonce()) ?>">
document.addEventListener('DOMContentLoaded', function () {
  var el = document.getElementById('pb-fullcalendar');
  if (!el || !window.FullCalendar) return;

  var canCreate = <?= can('sales.create') ? 'true' : 'false' ?>;
  var cal = new window.FullCalendar.Calendar(el, {
    initialView: window.innerWidth < 768 ? 'listWeek' : 'dayGridMonth',
    locale: <?= json_encode(current_locale()) ?>,
    firstDay: 1,
    height: 'auto',
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: 'dayGridMonth,timeGridWeek,listWeek'
    },
    buttonText: {
      today: <?= json_encode(t('calendar.btn_today')) ?>,
      month: <?= json_encode(t('calendar.btn_month')) ?>,
      week: <?= json_encode(t('calendar.btn_week')) ?>,
      list: <?= json_encode(t('calendar.btn_list')) ?>
    },
    events: <?= json_encode(base_url('calendar/events')) ?>,
    dateClick: function (info) {
      if (canCreate) {
        window.location.href = <?= json_encode(base_url('sales/orders/create')) ?> + '?start=' + encodeURIComponent(info.dateStr);
      }
    }
  });
  cal.render();
});
</script>
<?= $this->endSection() ?>
