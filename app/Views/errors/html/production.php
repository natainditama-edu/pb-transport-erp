<?php
$loc = (function_exists('session') && session('locale') === 'en') ? 'en' : 'id';
$tr  = static fn (string $k): string => function_exists('lang') ? (string) lang('App.' . $k, [], $loc) : $k;
?>
<!DOCTYPE html>
<html lang="<?= esc($loc) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title><?= esc($tr('errors.prod_title')) ?> | PB Transport</title>
  <link rel="icon" href="/favicon.ico" sizes="any">
  <link rel="stylesheet" href="/assets/css/pb-erp.css">
</head>
<body class="pb-login-body">
  <main class="pb-login-wrap">
    <div class="pb-login-brand">
      <img src="/assets/images/logo.png" alt="PB Transport" width="56" height="56" class="pb-login-logo">
      <h1 class="pb-login-title">PB Transport</h1>
      <p class="pb-login-sub"><?= esc($tr('errors.prod_title')) ?></p>
    </div>
    <div class="pb-card pb-card-elevated" style="text-align: center;">
      <p class="pb-muted" style="margin-bottom: 1.25rem;"><?= esc($tr('errors.prod_desc')) ?></p>
      <a href="/dashboard" class="pb-btn pb-btn-primary"><?= esc($tr('errors.back_dashboard')) ?></a>
    </div>
  </main>
</body>
</html>
