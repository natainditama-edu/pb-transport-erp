<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('audit.title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('audit.subtitle')) ?></p>
  </div>
</div>

<div class="pb-filter-chips" role="group" aria-label="<?= esc(t('common.filter')) ?>">
  <a href="<?= base_url('audit/logs') ?>" class="pb-chip <?= $selectedAction === '' ? 'is-active' : '' ?>"><?= esc(t('audit.all_actions')) ?></a>
  <a href="<?= base_url('audit/logs?action=CREATE_ORDER') ?>" class="pb-chip <?= $selectedAction === 'CREATE_ORDER' ? 'is-active' : '' ?>"><?= esc(t('audit.act_new_order')) ?></a>
  <a href="<?= base_url('audit/logs?action=VERIFY_DP_CONFIRM') ?>" class="pb-chip <?= $selectedAction === 'VERIFY_DP_CONFIRM' ? 'is-active' : '' ?>"><?= esc(t('audit.act_verify_dp')) ?></a>
  <a href="<?= base_url('audit/logs?action=ISSUE_SPK_DEPARTURE') ?>" class="pb-chip <?= $selectedAction === 'ISSUE_SPK_DEPARTURE' ? 'is-active' : '' ?>"><?= esc(t('audit.act_spk_depart')) ?></a>
  <a href="<?= base_url('audit/logs?action=RETURN_TRIP') ?>" class="pb-chip <?= $selectedAction === 'RETURN_TRIP' ? 'is-active' : '' ?>"><?= esc(t('audit.act_unit_return')) ?></a>
  <a href="<?= base_url('audit/logs?action=PAY_INVOICE') ?>" class="pb-chip <?= $selectedAction === 'PAY_INVOICE' ? 'is-active' : '' ?>"><?= esc(t('audit.act_pay_inv')) ?></a>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('audit.title')) ?>">
  <?php if (empty($logs)): ?>
    <div class="pb-state-box">
      <h2><?= esc(t('audit.empty_title')) ?></h2>
      <p><?= esc(t('audit.empty_desc')) ?></p>
      <a href="<?= base_url('audit/logs') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('audit.show_all')) ?></a>
    </div>
  <?php else: ?>
    <div class="pb-table-wrap">
      <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('audit.search_logs')) ?>">
        <thead>
          <tr>
            <th><?= esc(t('fleet.col_time')) ?></th>
            <th><?= esc(t('audit.col_user')) ?></th>
            <th><?= esc(t('audit.col_action')) ?></th>
            <th><?= esc(t('audit.col_entity')) ?></th>
            <th data-nosort><?= esc(t('audit.col_diff')) ?></th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td class="pb-mono" data-sort-value="<?= (int) $l['id'] ?>"><?= date('d/m/Y H:i:s', strtotime((string) $l['created_at'])) ?></td>
              <td>
                <div class="pb-strong"><?= esc($l['user_name'] ?: t('common.system')) ?></div>
                <div class="pb-muted pb-mono text-xs">@<?= esc($l['username'] ?: 'system') ?></div>
              </td>
              <td><span class="pb-badge pb-mono"><?= esc($l['action']) ?></span></td>
              <td class="pb-mono"><?= esc($l['entity_name']) ?> #<?= (int) $l['entity_id'] ?></td>
              <td>
                <?php if (! empty($l['old_values']) || ! empty($l['new_values'])): ?>
                  <details>
                    <summary class="pb-muted text-xs pb-strong" style="cursor: pointer; padding: 4px 0;"><?= esc(t('audit.view_diff')) ?></summary>
                    <div class="pb-mono text-xs" style="margin-top: 6px; padding: 8px 10px; background: var(--pb-surface); border-radius: 6px; max-width: 380px; overflow-x: auto;">
                      <?php if (! empty($l['old_values'])): ?>
                        <div style="color: var(--pb-error);"><?= esc(t('audit.before')) ?> <?= esc((string) $l['old_values']) ?></div>
                      <?php endif; ?>
                      <?php if (! empty($l['new_values'])): ?>
                        <div style="color: var(--pb-success);"><?= esc(t('audit.after')) ?> <?= esc((string) $l['new_values']) ?></div>
                      <?php endif; ?>
                    </div>
                  </details>
                <?php else: ?>
                  <span class="pb-muted">-</span>
                <?php endif; ?>
              </td>
              <td class="pb-mono pb-muted"><?= esc($l['ip_address']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
