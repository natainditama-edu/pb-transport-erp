<?php $locale = current_locale(); ?>
<!DOCTYPE html>
<html lang="<?= esc($locale) ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0B0B0B">
  <title><?= esc(t('auth.page_title')) ?> | <?= esc(t('brand.short_name')) ?></title>
  <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&family=Nunito+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/css/pb-erp.css') ?>">
</head>

<body class="pb-login-body">
  <main id="main-content" class="pb-login-wrap">
    <div style="display: flex; justify-content: flex-end; margin-bottom: 0.75rem;">
      <form action="<?= base_url('locale') ?>" method="post" class="pb-lang-switch" aria-label="<?= esc(t('nav.language_switcher')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="login">
        <button type="submit" name="locale" value="id" class="pb-lang-btn <?= $locale === 'id' ? 'is-active' : '' ?>" data-no-loading>ID</button>
        <button type="submit" name="locale" value="en" class="pb-lang-btn <?= $locale === 'en' ? 'is-active' : '' ?>" data-no-loading>EN</button>
      </form>
    </div>

    <div class="pb-login-brand">
      <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc(t('brand.logo_alt')) ?>" width="56" height="56" fetchpriority="high" class="pb-login-logo">
      <h1 class="pb-login-title"><?= esc(t('brand.short_name')) ?></h1>
      <p class="pb-login-sub"><?= esc(t('auth.subtitle')) ?></p>
    </div>

    <div class="pb-card pb-card-elevated pb-login-card">
      <?php if (session()->getFlashdata('error')): ?>
        <div class="pb-alert pb-alert-error" role="alert">
          <div><?= esc((string) session()->getFlashdata('error')) ?></div>
        </div>
      <?php endif; ?>
      <?php if (session()->getFlashdata('success')): ?>
        <div class="pb-alert pb-alert-success" role="status">
          <div><?= esc((string) session()->getFlashdata('success')) ?></div>
        </div>
      <?php endif; ?>

      <form action="<?= base_url('login') ?>" method="post" class="pb-form-grid">
        <?= csrf_field() ?>
        <div class="pb-field">
          <label for="login-username" class="pb-label"><?= esc(t('auth.username')) ?></label>
          <input type="text" id="login-username" name="username" class="pb-input" autocomplete="username" maxlength="50" value="<?= esc((string) old('username')) ?>" required autofocus>
        </div>
        <div class="pb-field">
          <label for="login-password" class="pb-label"><?= esc(t('auth.password')) ?></label>
          <input type="password" id="login-password" name="password" class="pb-input" autocomplete="current-password" maxlength="255" required>
        </div>
        <button type="submit" class="pb-btn pb-btn-primary pb-btn-lg" style="width:100%;" data-loading-text="<?= esc(t('auth.verifying')) ?>"><?= esc(t('auth.sign_in')) ?></button>
      </form>
    </div>
  </main>
  <script type="application/json" id="pb-i18n">
    <?= js_i18n_payload() ?>
  </script>
  <script src="<?= base_url('assets/js/pb-erp.js') ?>" defer></script>
</body>

</html>