<?php
$uri         = uri_string();
$locale      = current_locale();
$fullName    = (string) (session()->get('full_name') ?? t('roles.guest'));
$nameParts   = explode(' ', $fullName);
$shortName   = trim(($nameParts[0] ?? '') . ' ' . ($nameParts[1] ?? ''));
$initial     = strtoupper(substr($fullName, 0, 1));
$badges      = $navBadges ?? ['pending_dp' => 0, 'active_trips' => 0, 'service_alerts' => 0];
$currentPath = $uri === '' ? 'dashboard' : $uri;
?>
<!DOCTYPE html>
<html lang="<?= esc($locale) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0B0B0B">
  <title><?= esc($title ?? t('nav.dashboard')) ?> | <?= esc(t('brand.short_name')) ?></title>
  <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&family=Nunito+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/vendor/flatpickr/flatpickr.min.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/pb-erp.css') ?>">
</head>
<body>
  <a href="#main-content" class="pb-skip-link"><?= esc(t('nav.skip_to_content')) ?></a>
  <div id="pb-live-region" class="sr-only" aria-live="polite" aria-atomic="true"></div>
  <div class="pb-sidebar-backdrop" data-sidebar-backdrop aria-hidden="true"></div>

  <div class="pb-app-shell">
    <aside class="pb-sidebar" aria-label="<?= esc(t('nav.sidebar_label')) ?>">
      <div class="pb-sidebar-head">
        <a href="<?= base_url('dashboard') ?>" class="pb-brand">
          <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc(t('brand.logo_alt')) ?>" width="38" height="38" fetchpriority="high" class="pb-brand-logo">
          <span>
            <span class="pb-brand-name"><?= esc(t('brand.name')) ?></span>
            <span class="pb-brand-tag"><?= esc(t('brand.tagline')) ?></span>
          </span>
        </a>
        <button type="button" class="pb-sidebar-close" data-sidebar-close aria-label="<?= esc(t('nav.close_menu')) ?>">✕</button>
      </div>

      <nav class="pb-sidebar-nav" aria-label="<?= esc(t('nav.sidebar_label')) ?>">
        <div class="pb-side-group">
          <div class="pb-side-heading"><?= esc(t('nav.group_overview')) ?></div>
          <a href="<?= base_url('dashboard') ?>" class="pb-side-link" <?= ($uri === '' || $uri === 'dashboard') ? 'aria-current="page"' : '' ?>>
            <span class="pb-side-link-inner">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
              <span><?= esc(t('nav.dashboard')) ?></span>
            </span>
          </a>
          <?php if (can('calendar.view')): ?>
            <a href="<?= base_url('calendar') ?>" class="pb-side-link" <?= str_starts_with($uri, 'calendar') ? 'aria-current="page"' : '' ?>>
              <span class="pb-side-link-inner">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                <span><?= esc(t('nav.calendar')) ?></span>
              </span>
            </a>
          <?php endif; ?>
        </div>

        <?php if (can_any(['sales.view', 'availability.view', 'procurement.view', 'fleet.view'])): ?>
          <div class="pb-side-group">
            <div class="pb-side-heading"><?= esc(t('nav.group_operations')) ?></div>
            <?php if (can('sales.view')): ?>
              <a href="<?= base_url('sales/orders') ?>" class="pb-side-link" <?= str_starts_with($uri, 'sales/orders') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                  <span><?= esc(t('nav.orders')) ?></span>
                </span>
              </a>
            <?php endif; ?>
            <?php if (can('availability.view')): ?>
              <a href="<?= base_url('sales/availability') ?>" class="pb-side-link" <?= str_starts_with($uri, 'sales/availability') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9 12l2 2 4-4"/></svg>
                  <span><?= esc(t('nav.availability')) ?></span>
                </span>
              </a>
            <?php endif; ?>
            <?php if (can('procurement.view')): ?>
              <a href="<?= base_url('procurement/orders') ?>" class="pb-side-link" <?= str_starts_with($uri, 'procurement') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/></svg>
                  <span><?= esc(t('nav.procurement')) ?></span>
                </span>
              </a>
            <?php endif; ?>
            <?php if (can('fleet.view')): ?>
              <a href="<?= base_url('fleet/dispatches') ?>" class="pb-side-link" <?= (str_starts_with($uri, 'fleet/dispatches') || str_starts_with($uri, 'fleet/checklists')) ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 17h14v-5l-2-5H7L5 12v5z"/><circle cx="7.5" cy="17.5" r="1.5"/><circle cx="16.5" cy="17.5" r="1.5"/></svg>
                  <span><?= esc(t('nav.dispatches')) ?></span>
                </span>
                <?php if ((int) $badges['active_trips'] > 0): ?>
                  <span class="pb-nav-count"><?= (int) $badges['active_trips'] ?></span>
                <?php endif; ?>
              </a>
              <a href="<?= base_url('fleet/maintenance') ?>" class="pb-side-link" <?= str_starts_with($uri, 'fleet/maintenance') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4l-6.3 6.3 2 2 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2-2 2.5-2.5z"/></svg>
                  <span><?= esc(t('nav.maintenance')) ?></span>
                </span>
                <?php if ((int) $badges['service_alerts'] > 0): ?>
                  <span class="pb-nav-count"><?= (int) $badges['service_alerts'] ?></span>
                <?php endif; ?>
              </a>
              <a href="<?= base_url('fleet/odometer') ?>" class="pb-side-link" <?= str_starts_with($uri, 'fleet/odometer') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 14l4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/></svg>
                  <span><?= esc(t('nav.odometer')) ?></span>
                </span>
              </a>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if (can_any(['finance.verify_dp', 'finance.view', 'finance.profit'])): ?>
          <div class="pb-side-group">
            <div class="pb-side-heading"><?= esc(t('nav.group_finance')) ?></div>
            <?php if (can('finance.verify_dp')): ?>
              <a href="<?= base_url('finance/dp') ?>" class="pb-side-link" <?= str_starts_with($uri, 'finance/dp') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                  <span><?= esc(t('nav.dp_verification')) ?></span>
                </span>
                <?php if ((int) $badges['pending_dp'] > 0): ?>
                  <span class="pb-nav-count"><?= (int) $badges['pending_dp'] ?></span>
                <?php endif; ?>
              </a>
            <?php endif; ?>
            <?php if (can('finance.view')): ?>
              <a href="<?= base_url('finance/invoices') ?>" class="pb-side-link" <?= str_starts_with($uri, 'finance/invoices') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                  <span><?= esc(t('nav.invoices')) ?></span>
                </span>
              </a>
              <a href="<?= base_url('finance/payables') ?>" class="pb-side-link" <?= str_starts_with($uri, 'finance/payables') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 9V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><rect x="9" y="11" width="12" height="8" rx="2"/></svg>
                  <span><?= esc(t('nav.payables')) ?></span>
                </span>
              </a>
            <?php endif; ?>
            <?php if (can('finance.profit')): ?>
              <a href="<?= base_url('finance/profit') ?>" class="pb-side-link" <?= str_starts_with($uri, 'finance/profit') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 4 5-6"/></svg>
                  <span><?= esc(t('nav.profit')) ?></span>
                </span>
              </a>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if (can('accounting.view')): ?>
          <div class="pb-side-group">
            <div class="pb-side-heading"><?= esc(t('nav.group_accounting')) ?></div>
            <a href="<?= base_url('accounting/journals') ?>" class="pb-side-link" <?= str_starts_with($uri, 'accounting/journals') ? 'aria-current="page"' : '' ?>>
              <span class="pb-side-link-inner">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                <span><?= esc(t('nav.journals')) ?></span>
              </span>
            </a>
            <a href="<?= base_url('accounting/coa') ?>" class="pb-side-link" <?= str_starts_with($uri, 'accounting/coa') ? 'aria-current="page"' : '' ?>>
              <span class="pb-side-link-inner">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                <span><?= esc(t('nav.coa')) ?></span>
              </span>
            </a>
            <a href="<?= base_url('accounting/payments') ?>" class="pb-side-link" <?= str_starts_with($uri, 'accounting/payments') ? 'aria-current="page"' : '' ?>>
              <span class="pb-side-link-inner">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                <span><?= esc(t('nav.payments')) ?></span>
              </span>
            </a>
            <a href="<?= base_url('accounting/reports') ?>" class="pb-side-link" <?= str_starts_with($uri, 'accounting/reports') ? 'aria-current="page"' : '' ?>>
              <span class="pb-side-link-inner">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>
                <span><?= esc(t('nav.reports')) ?></span>
              </span>
            </a>
          </div>
        <?php endif; ?>

        <?php if (can_any(['master.vehicles.view', 'master.drivers.view', 'master.customers.view', 'master.vendors.view', 'audit.view'])): ?>
          <div class="pb-side-group">
            <div class="pb-side-heading"><?= esc(t('nav.group_master')) ?></div>
            <?php if (can('master.vehicles.view')): ?>
              <a href="<?= base_url('master/vehicles') ?>" class="pb-side-link" <?= str_starts_with($uri, 'master/vehicles') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner"><span><?= esc(t('nav.vehicles')) ?></span></span>
              </a>
            <?php endif; ?>
            <?php if (can('master.drivers.view')): ?>
              <a href="<?= base_url('master/drivers') ?>" class="pb-side-link" <?= str_starts_with($uri, 'master/drivers') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner"><span><?= esc(t('nav.drivers')) ?></span></span>
              </a>
            <?php endif; ?>
            <?php if (can('master.customers.view')): ?>
              <a href="<?= base_url('master/customers') ?>" class="pb-side-link" <?= str_starts_with($uri, 'master/customers') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner"><span><?= esc(t('nav.customers')) ?></span></span>
              </a>
            <?php endif; ?>
            <?php if (can('master.vendors.view')): ?>
              <a href="<?= base_url('master/vendors') ?>" class="pb-side-link" <?= str_starts_with($uri, 'master/vendors') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner"><span><?= esc(t('nav.vendors')) ?></span></span>
              </a>
            <?php endif; ?>
            <?php if (can('audit.view')): ?>
              <a href="<?= base_url('audit/logs') ?>" class="pb-side-link" <?= str_starts_with($uri, 'audit') ? 'aria-current="page"' : '' ?>>
                <span class="pb-side-link-inner"><span><?= esc(t('nav.audit')) ?></span></span>
              </a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </nav>
    </aside>

    <div class="pb-workspace">
      <header class="pb-topbar">
        <div class="pb-topbar-inner">
          <div class="pb-topbar-left">
            <button type="button" class="pb-menu-toggle" data-sidebar-open>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
              <span><?= esc(t('nav.open_menu')) ?></span>
            </button>
            <span class="pb-topbar-title"><?= esc($title ?? t('nav.dashboard')) ?></span>
          </div>

          <div class="pb-header-actions">
            <?php if (can('search.use')): ?>
              <form action="<?= base_url('search') ?>" method="get" class="pb-quick-search" role="search">
                <label for="pb-global-q" class="sr-only"><?= esc(t('nav.global_search_label')) ?></label>
                <input type="search" id="pb-global-q" name="q" maxlength="60" placeholder="<?= esc(t('nav.global_search_placeholder')) ?>" value="<?= esc((string) ($searchQuery ?? '')) ?>">
                <button type="submit" aria-label="<?= esc(t('nav.run_search')) ?>">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                </button>
              </form>
            <?php endif; ?>

            <form action="<?= base_url('locale') ?>" method="post" class="pb-lang-switch" aria-label="<?= esc(t('nav.language_switcher')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="return_to" value="<?= esc($currentPath) ?>">
              <button type="submit" name="locale" value="id" class="pb-lang-btn <?= $locale === 'id' ? 'is-active' : '' ?>" data-no-loading>ID</button>
              <button type="submit" name="locale" value="en" class="pb-lang-btn <?= $locale === 'en' ? 'is-active' : '' ?>" data-no-loading>EN</button>
            </form>

            <details class="pb-user-menu">
              <summary class="pb-user-trigger">
                <span class="pb-user-avatar" aria-hidden="true"><?= esc($initial) ?></span>
                <span><?= esc($shortName) ?></span>
              </summary>
              <div class="pb-user-dropdown">
                <div class="pb-user-dropdown-head">
                  <div class="pb-user-dropdown-name"><?= esc($fullName) ?></div>
                  <span class="pb-badge pb-badge-promo"><?= esc(role_label()) ?></span>
                </div>
                <form action="<?= base_url('logout') ?>" method="post">
                  <?= csrf_field() ?>
                  <button type="submit" class="pb-btn pb-btn-secondary pb-btn-sm" style="width:100%;"><?= esc(t('nav.logout')) ?></button>
                </form>
              </div>
            </details>
          </div>
        </div>
      </header>

      <main id="main-content" class="pb-main" tabindex="-1">
        <div class="pb-container">
          <?php if (session()->getFlashdata('success')): ?>
            <div class="pb-alert pb-alert-success" role="status">
              <div><strong><?= esc(t('common.success_prefix')) ?></strong> <?= esc((string) session()->getFlashdata('success')) ?></div>
            </div>
          <?php endif; ?>

          <?php if (session()->getFlashdata('error')): ?>
            <div class="pb-alert pb-alert-error" role="alert">
              <div><strong><?= esc(t('common.error_prefix')) ?></strong> <?= esc((string) session()->getFlashdata('error')) ?></div>
            </div>
          <?php endif; ?>

          <?= $this->renderSection('content') ?>
        </div>
      </main>

      <footer class="pb-footer">
        <div class="pb-container pb-footer-inner">
          <div><?= esc(t('brand.footer')) ?></div>
        </div>
      </footer>
    </div>
  </div>

  <script type="application/json" id="pb-i18n"><?= js_i18n_payload() ?></script>
  <script src="<?= base_url('assets/vendor/flatpickr/flatpickr.min.js') ?>" defer></script>
  <?php if ($locale === 'id'): ?>
    <script src="<?= base_url('assets/vendor/flatpickr/id.js') ?>" defer></script>
  <?php endif; ?>
  <script src="<?= base_url('assets/js/pb-erp.js') ?>" defer></script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
