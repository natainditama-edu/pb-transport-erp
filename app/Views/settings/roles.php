<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var list<array<string, mixed>> $roles
 * @var array<string, list<string>> $permissionGroups
 * @var int $totalPermissions
 */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('roles_admin.title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('roles_admin.subtitle')) ?></p>
  </div>
  <div class="pb-page-actions">
    <button type="button" class="pb-btn pb-btn-primary" data-dialog-open="dialog-add-role"><?= esc(t('roles_admin.add_btn')) ?></button>
  </div>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('roles_admin.title')) ?>">
  <div class="pb-table-wrap">
    <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('roles_admin.search')) ?>">
      <thead>
        <tr>
          <th><?= esc(t('roles_admin.col_role')) ?></th>
          <th><?= esc(t('roles_admin.col_permissions')) ?></th>
          <th><?= esc(t('roles_admin.col_users')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($roles as $r): ?>
          <?php $isOwner = $r['role_name'] === \App\Libraries\Rbac::SUPER_ROLE; ?>
          <tr>
            <td>
              <a href="<?= base_url('settings/roles/show/' . (int) $r['id']) ?>" class="pb-link-strong"><?= esc(role_label((string) $r['role_name'])) ?></a>
              <div class="pb-muted pb-mono text-xs"><?= esc($r['role_name']) ?></div>
            </td>
            <td data-sort-value="<?= $isOwner ? $totalPermissions : (int) $r['permission_count'] ?>">
              <?= $isOwner ? esc(t('roles_admin.all_permissions')) : esc(t('roles_admin.permission_count', [(int) $r['permission_count'], $totalPermissions])) ?>
            </td>
            <td data-sort-value="<?= (int) $r['user_count'] ?>"><?= (int) $r['user_count'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<dialog id="dialog-add-role" class="pb-dialog pb-dialog-wide" aria-labelledby="dlg-add-role-title">
  <form action="<?= base_url('settings/roles/store') ?>" method="post">
    <?= csrf_field() ?>
    <div class="pb-dialog-head">
      <h2 id="dlg-add-role-title"><?= esc(t('roles_admin.add_title')) ?></h2>
      <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
    </div>
    <div class="pb-dialog-body pb-form-grid">
      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="nr-code" class="pb-label"><?= esc(t('fields.role_name')) ?></label>
          <input type="text" id="nr-code" name="role_name" class="pb-input pb-mono" maxlength="50" pattern="[A-Za-z][A-Za-z0-9_]+" placeholder="WAREHOUSE_STAFF" required value="<?= esc(old('role_name', '')) ?>" aria-describedby="nr-code-help">
          <p id="nr-code-help" class="pb-help"><?= esc(t('roles_admin.code_help')) ?></p>
        </div>
        <div class="pb-field">
          <label for="nr-desc" class="pb-label"><?= esc(t('fields.role_description')) ?></label>
          <input type="text" id="nr-desc" name="role_description" class="pb-input" maxlength="255" placeholder="<?= esc(t('roles_admin.description_ph')) ?>" required value="<?= esc(old('role_description', '')) ?>">
        </div>
      </div>
      <?= view('settings/_permission_fields', [
          'permissionGroups' => $permissionGroups,
          'granted'          => (array) old('permissions', []),
          'readonly'         => false,
          'idPrefix'         => 'nr',
      ]) ?>
    </div>
    <div class="pb-dialog-foot">
      <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
      <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('roles_admin.add_submit')) ?></button>
    </div>
  </form>
</dialog>

<?= $this->endSection() ?>
