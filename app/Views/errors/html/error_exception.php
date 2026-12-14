<?php
$loc = (function_exists('session') && session('locale') === 'en') ? 'en' : 'id';
$tr  = static fn (string $k, array $a = []): string => function_exists('lang') ? (string) lang('App.' . $k, $a, $loc) : $k;
?>
<!DOCTYPE html>
<html lang="<?= esc($loc) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title><?= esc($title) ?> | PB Transport</title>
  <link rel="icon" href="/favicon.ico" sizes="any">
  <link rel="stylesheet" href="/assets/css/pb-erp.css">
</head>
<body class="pb-login-body">
  <main style="width: 100%; max-width: 920px; margin: 0 auto;">
    <div class="pb-card pb-card-elevated">
      <div class="pb-card-head">
        <div>
          <h1 class="text-xl"><?= esc($title) ?><?= $exception->getCode() ? ' (#' . esc((string) $exception->getCode()) . ')' : '' ?></h1>
          <p class="pb-muted text-xs"><?= esc($tr('errors.env_time', [date('H:i:s'), ENVIRONMENT])) ?></p>
        </div>
        <a href="/dashboard" class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc($tr('errors.back_dashboard')) ?></a>
      </div>

      <div class="pb-alert pb-alert-error" role="alert">
        <div><?= nl2br(esc($exception->getMessage())) ?></div>
      </div>

      <p class="pb-mono text-xs" style="margin-bottom: 1rem;">
        <strong><?= esc(clean_path($file)) ?></strong> : <strong><?= esc((string) $line) ?></strong>
      </p>

      <details>
        <summary class="pb-btn pb-btn-secondary pb-btn-sm"><?= esc($tr('errors.backtrace')) ?></summary>
        <div class="pb-table-wrap" style="margin-top: 0.75rem;">
          <table class="pb-table">
            <thead>
              <tr>
                <th><?= esc($tr('errors.file')) ?></th>
                <th><?= esc($tr('errors.line')) ?></th>
                <th><?= esc($tr('errors.function')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($trace as $row): ?>
                <tr>
                  <td class="pb-mono text-xs"><?= isset($row['file']) && is_file($row['file']) ? esc(clean_path($row['file'])) : '{internal}' ?></td>
                  <td class="pb-mono text-xs"><?= isset($row['line']) ? (int) $row['line'] : '-' ?></td>
                  <td class="pb-mono text-xs"><?= esc(($row['class'] ?? '') . ($row['type'] ?? '') . ($row['function'] ?? '')) ?>()</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </details>
    </div>
  </main>
</body>
</html>
