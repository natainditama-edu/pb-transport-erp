<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $role
 * @var bool $isOwner
 * @var list<string> $granted
 * @var array<string, list<string>> $permissionGroups
 * @var list<array<string, mixed>> $members
 */
$rid       = (int) $role['id'];
$isSystem  = (int) $role['is_system'] === 1;
$canDelete = ! $isSystem && $members === [];
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      <h1><?= esc(role_label((string) $role['role_name'])) ?></h1>
      <span class="pb-badge"><?= esc($isSystem ? t('roles_admin.system_role') : t('roles_admin.custom_role')) ?></span>
    </div>
    <p class="pb-page-subtitle pb-mono"><?= esc($role['role_name']) ?></p>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('settings/roles') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
    <?php if ($canDelete): ?>
      <form action="<?= base_url('settings/roles/delete/' . $rid) ?>" method="post" data-confirm="<?= esc(t('roles_admin.delete_confirm', [$role['role_name']])) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="pb-btn pb-btn-secondary" style="color:var(--pb-error);border-color:var(--pb-error-border);"><?= esc(t('roles_admin.delete_btn')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php if ($isOwner): ?>
  <div class="pb-alert" role="note"><div><?= esc(t('roles_admin.owner_note')) ?></div></div>
<?php endif; ?>

<div class="pb-stack">
  <section class="pb-card pb-card-elevated" aria-labelledby="role-perm-title">
    <form action="<?= base_url('settings/roles/update/' . $rid) ?>" method="post" class="pb-form-grid">
      <?= csrf_field() ?>
      <div class="pb-card-head">
        <h2 id="role-perm-title"><?= esc(t('roles_admin.permissions_title')) ?></h2>
      </div>
      <div class="pb-field">
        <label for="role-desc" class="pb-label"><?= esc(t('fields.role_description')) ?></label>
        <input type="text" id="role-desc" name="role_description" class="pb-input" maxlength="255" required value="<?= esc((string) $role['description']) ?>" <?= $isOwner ? 'disabled' : '' ?>>
      </div>
      <?= view('settings/_permission_fields', [
          'permissionGroups' => $permissionGroups,
          'granted'          => $granted,
          'readonly'         => $isOwner,
          'idPrefix'         => 'rp',
      ]) ?>
      <?php if (! $isOwner): ?>
        <div>
          <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('roles_admin.save_btn')) ?></button>
        </div>
      <?php endif; ?>
    </form>
  </section>

  <section class="pb-card" aria-labelledby="role-members-title">
    <div class="pb-card-head">
      <h2 id="role-members-title"><?= esc(t('roles_admin.members_title', [count($members)])) ?></h2>
    </div>
    <?php if ($members === []): ?>
      <p class="pb-muted"><?= esc(t('roles_admin.no_members')) ?></p>
    <?php else: ?>
      <ul class="pb-kv-list" style="list-style:none;margin:0;padding:0;">
        <?php foreach ($members as $m): ?>
          <li class="pb-kv-row">
            <a href="<?= base_url('settings/users/show/' . (int) $m['id']) ?>"><?= esc($m['full_name']) ?></a>
            <span class="pb-mono pb-muted text-xs"><?= esc($m['username']) ?><?= (int) $m['is_active'] === 1 ? '' : ' · ' . esc(t('users.inactive')) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<?= $this->endSection() ?>
