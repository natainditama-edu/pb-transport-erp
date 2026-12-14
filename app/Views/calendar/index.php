<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php if (can('availability.view')): ?>
  <nav class="pb-subnav" aria-label="<?= esc(t('nav.calendar')) ?>">
    <a href="<?= base_url('calendar') ?>" class="pb-chip" aria-current="page"><?= esc(t('nav.calendar')) ?></a>
    <a href="<?= base_url('sales/availability') ?>" class="pb-chip"><?= esc(t('nav.availability')) ?></a>
  </nav>
<?php endif; ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('calendar.title')) ?></h1>
  </div>
  <?php if (can('sales.create')): ?>
    <div class="pb-page-actions">
      <a href="<?= base_url('sales/orders/create') ?>" class="pb-btn pb-btn-primary"><?= esc(t('sales.new_contract')) ?></a>
    </div>
  <?php endif; ?>
</div>

<ul class="pb-cal-legend" aria-label="<?= esc(t('calendar.legend_label')) ?>">
  <?php foreach (\App\Models\CalendarEventModel::LEGEND as [$bg, $border, , $labelKey, $perm]): ?>
    <?php if (can($perm)): ?>
      <li><span class="pb-cal-swatch" style="background:<?= esc($bg, 'attr') ?>; border-color:<?= esc($border, 'attr') ?>;" aria-hidden="true"></span><?= esc(t($labelKey)) ?></li>
    <?php endif; ?>
  <?php endforeach; ?>
</ul>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('calendar.title')) ?>">
  <div id="pb-fullcalendar"></div>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= asset_url('assets/vendor/fullcalendar/index.global.min.js') ?>" defer></script>
<?php if (current_locale() === 'id'): ?>
  <script src="<?= asset_url('assets/vendor/fullcalendar/id.global.min.js') ?>" defer></script>
<?php endif; ?>
<script nonce="<?= esc(csp_nonce()) ?>">
  document.addEventListener('DOMContentLoaded', function() {
    var el = document.getElementById('pb-fullcalendar');
    if (!el || !window.FullCalendar) return;

    var canCreate = <?= can('sales.create') ? 'true' : 'false' ?>;
    var cal = new window.FullCalendar.Calendar(el, {
      initialView: window.innerWidth < 768 ? 'listWeek' : 'dayGridMonth',
      locale: <?= json_encode(current_locale()) ?>,
      firstDay: 1,
      height: 'auto',
      fixedWeekCount: false,
      eventDisplay: 'block',
      dayMaxEvents: 3,
      views: {
        dayGridMonth: { displayEventTime: false }
      },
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
      dateClick: function(info) {
        if (canCreate) {
          window.location.href = <?= json_encode(base_url('sales/orders/create')) ?> + '?start=' + encodeURIComponent(info.dateStr);
        }
      }
    });
    cal.render();
  });
</script>
<?= $this->endSection() ?>