<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var string $selectedAction
 * @var list<array<string, mixed>> $logs
 */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('audit.title')) ?></h1>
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
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td data-sort-value="<?= (int) $l['id'] ?>">
                <div class="pb-mono"><?= date('d/m/Y H:i:s', strtotime((string) $l['created_at'])) ?></div>
              </td>
              <td>
                <div class="pb-strong"><?= esc($l['user_name'] ?: t('common.system')) ?></div>
              </td>
              <td><span class="pb-badge pb-mono"><?= esc($l['action']) ?></span></td>
              <td class="pb-mono"><?= esc($l['entity_name']) ?> #<?= (int) $l['entity_id'] ?></td>
              <td>
                <?php
                $before = json_decode((string) ($l['old_values'] ?? ''), true) ?: [];
                $after  = json_decode((string) ($l['new_values'] ?? ''), true) ?: [];
                $fields = array_unique(array_merge(array_keys($before), array_keys($after)));
                ?>
                <details class="pb-audit-diff">
                  <summary><?= esc(t('audit.view_diff')) ?></summary>
                  <?php if ($fields !== []): ?>
                    <div class="pb-audit-diff-grid" role="group" aria-label="<?= esc(t('audit.col_diff')) ?>">
                      <span class="pb-audit-diff-head"><?= esc(t('audit.col_field')) ?></span>
                      <span class="pb-audit-diff-head"><?= esc(t('audit.before')) ?></span>
                      <span class="pb-audit-diff-head"><?= esc(t('audit.after')) ?></span>
                      <?php foreach ($fields as $field): ?>
                        <span class="pb-audit-diff-field"><?= esc((string) $field) ?></span>
                        <span class="is-before"><?= esc(audit_value($before[$field] ?? null)) ?></span>
                        <span class="is-after"><?= esc(audit_value($after[$field] ?? null)) ?></span>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                  <dl class="pb-audit-meta">
                    <dt><?= esc(t('audit.ip_address')) ?></dt>
                    <dd class="pb-mono"><?= esc($l['ip_address'] ?: '-') ?></dd>
                    <dt><?= esc(t('audit.user_agent')) ?></dt>
                    <dd><?= esc($l['user_agent'] ?: '-') ?></dd>
                  </dl>
                </details>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>