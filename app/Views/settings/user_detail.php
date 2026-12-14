<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $roles
 * @var bool $isSelf
 * @var string|null $newPassword
 */
$fmt = static fn (?string $dt): string => $dt ? date('d/m/Y H:i', strtotime($dt)) : '-';
$uid = (int) $user['id'];
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      <h1><?= esc($user['full_name']) ?></h1>
      <span class="pb-badge <?= (int) $user['is_active'] === 1 ? 'pb-badge-success' : 'pb-badge-error' ?>">
        <?= esc((int) $user['is_active'] === 1 ? t('users.active') : t('users.inactive')) ?>
      </span>
    </div>
    <p class="pb-page-subtitle pb-mono"><?= esc($user['username']) ?></p>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('settings/users') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
  </div>
</div>

<?php if (! empty($newPassword)): ?>
  <section class="pb-alert pb-alert-success" role="status" aria-labelledby="new-pw-title">
    <div style="width:100%;">
      <strong id="new-pw-title"><?= esc(t('users.new_password_title')) ?></strong>
      <p class="text-xs" style="margin:.25rem 0 .75rem;"><?= esc(t('users.new_password_help')) ?></p>
      <div class="pb-secret-box"><span><?= esc($newPassword) ?></span></div>
    </div>
  </section>
<?php endif; ?>

<div class="pb-split">
  <section class="pb-card pb-card-elevated" aria-labelledby="usr-info-title">
    <div class="pb-card-head">
      <h2 id="usr-info-title"><?= esc(t('users.detail_title')) ?></h2>
    </div>
    <dl class="pb-detail-list">
      <dt><?= esc(t('fields.role_id')) ?></dt>
      <dd><a href="<?= base_url('settings/roles/show/' . (int) $user['role_id']) ?>"><?= esc(role_label((string) $user['role_name'])) ?></a></dd>
      <dt><?= esc(t('fields.phone_number')) ?></dt>
      <dd><?= esc($user['phone_number']) ?></dd>
      <dt><?= esc(t('users.col_last_login')) ?></dt>
      <dd><?= esc($fmt($user['last_login_at'] ?? null)) ?></dd>
      <dt><?= esc(t('common.created_at')) ?></dt>
      <dd><?= esc($fmt($user['created_at'] ?? null)) ?></dd>
      <dt><?= esc(t('common.updated_at')) ?></dt>
      <dd><?= esc($fmt($user['updated_at'] ?? null)) ?></dd>
    </dl>
  </section>

  <div class="pb-stack">
    <section class="pb-card pb-card-elevated" aria-labelledby="usr-access-title">
      <div class="pb-card-head">
        <div>
          <h2 id="usr-access-title"><?= esc(t('users.access_title')) ?></h2>
          <?php if ($isSelf): ?>
            <p class="pb-muted text-xs"><?= esc(t('users.self_note')) ?></p>
          <?php endif; ?>
        </div>
      </div>
      <form action="<?= base_url('settings/users/access/' . $uid) ?>" method="post" class="pb-form-grid">
        <?= csrf_field() ?>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="ua-role" class="pb-label"><?= esc(t('fields.role_id')) ?></label>
            <select id="ua-role" name="role_id" class="pb-select" <?= $isSelf ? 'disabled' : '' ?>>
              <?php foreach ($roles as $r): ?>
                <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === (int) $user['role_id'] ? 'selected' : '' ?>><?= esc(role_label((string) $r['role_name'])) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="pb-field">
            <label for="ua-active" class="pb-label"><?= esc(t('common.status')) ?></label>
            <select id="ua-active" name="is_active" class="pb-select" <?= $isSelf ? 'disabled' : '' ?>>
              <option value="1" <?= (int) $user['is_active'] === 1 ? 'selected' : '' ?>><?= esc(t('users.active')) ?></option>
              <option value="0" <?= (int) $user['is_active'] === 0 ? 'selected' : '' ?>><?= esc(t('users.inactive')) ?></option>
            </select>
          </div>
        </div>
        <?php if (! $isSelf): ?>
          <div>
            <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('users.save_access')) ?></button>
          </div>
        <?php endif; ?>
      </form>
    </section>

    <?php if (! $isSelf): ?>
      <section class="pb-card" aria-labelledby="usr-reset-title">
        <div class="pb-card-head">
          <div>
            <h2 id="usr-reset-title"><?= esc(t('users.reset_title')) ?></h2>
            <p class="pb-muted text-xs"><?= esc(t('users.reset_help')) ?></p>
          </div>
        </div>
        <form action="<?= base_url('settings/users/reset-password/' . $uid) ?>" method="post" data-confirm="<?= esc(t('users.reset_confirm', [$user['username']])) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="pb-btn pb-btn-secondary"><?= esc(t('users.reset_btn')) ?></button>
        </form>
      </section>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
