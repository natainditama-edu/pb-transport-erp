<?php
$loc = (function_exists('session') && session('locale') === 'en') ? 'en' : 'id';
$tr  = static fn (string $k): string => function_exists('lang') ? (string) lang('App.' . $k, [], $loc) : $k;
?>
<!DOCTYPE html>
<html lang="<?= esc($loc) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($tr('errors.not_found_title')) ?> (404) | <?= esc($tr('brand.short_name')) ?></title>
  <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/pb-erp.css') ?>">
</head>
<body class="pb-login-body">
  <main class="pb-login-wrap">
    <div class="pb-login-brand">
      <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc($tr('brand.logo_alt')) ?>" width="56" height="56" class="pb-login-logo">
      <h1 class="pb-login-title"><?= esc($tr('errors.not_found_title')) ?></h1>
      <p class="pb-login-sub"><?= esc($tr('errors.not_found_code')) ?></p>
    </div>
    <div class="pb-card pb-card-elevated" style="text-align: center;">
      <p class="pb-muted" style="margin-bottom: 1.25rem;">
        <?php if (ENVIRONMENT !== 'production' && ! empty($message)): ?>
          <?= nl2br(esc($message)) ?>
        <?php else: ?>
          <?= esc($tr('errors.not_found_desc')) ?>
        <?php endif; ?>
      </p>
      <a href="<?= base_url('dashboard') ?>" class="pb-btn pb-btn-primary"><?= esc($tr('errors.back_dashboard')) ?></a>
    </div>
  </main>
</body>
</html>
