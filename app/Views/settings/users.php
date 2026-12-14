<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var list<array<string, mixed>> $users
 * @var list<array<string, mixed>> $roles
 */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('users.title')) ?></h1>
  </div>
  <div class="pb-page-actions">
    <button type="button" class="pb-btn pb-btn-primary" data-dialog-open="dialog-add-user"><?= esc(t('users.add_btn')) ?></button>
  </div>
</div>

<section class="pb-card pb-card-elevated" aria-label="<?= esc(t('users.title')) ?>">
  <div class="pb-table-wrap">
    <table class="pb-table" data-pb-table data-search-placeholder="<?= esc(t('users.search')) ?>">
      <thead>
        <tr>
          <th><?= esc(t('fields.full_name')) ?></th>
          <th><?= esc(t('fields.role_id')) ?></th>
          <th><?= esc(t('common.status')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <a href="<?= base_url('settings/users/show/' . (int) $u['id']) ?>" class="pb-link-strong"><?= esc($u['full_name']) ?></a>
              <div class="pb-muted pb-mono text-xs"><?= esc($u['username']) ?></div>
            </td>
            <td><?= esc(role_label((string) $u['role_name'])) ?></td>
            <td>
              <span class="pb-badge <?= (int) $u['is_active'] === 1 ? 'pb-badge-success' : 'pb-badge-error' ?>">
                <?= esc((int) $u['is_active'] === 1 ? t('users.active') : t('users.inactive')) ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<dialog id="dialog-add-user" class="pb-dialog" aria-labelledby="dlg-add-user-title">
  <form action="<?= base_url('settings/users/store') ?>" method="post">
    <?= csrf_field() ?>
    <div class="pb-dialog-head">
      <h2 id="dlg-add-user-title"><?= esc(t('users.add_title')) ?></h2>
      <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-dialog-close><?= esc(t('common.close')) ?></button>
    </div>
    <div class="pb-dialog-body pb-form-grid">
      <div class="pb-field">
        <label for="nu-name" class="pb-label"><?= esc(t('fields.full_name')) ?></label>
        <input type="text" id="nu-name" name="full_name" class="pb-input" maxlength="100" placeholder="<?= esc(t('users.full_name_ph')) ?>" required value="<?= esc(old('full_name', '')) ?>">
      </div>
      <div class="pb-form-grid pb-form-grid-2">
        <div class="pb-field">
          <label for="nu-username" class="pb-label"><?= esc(t('fields.username')) ?></label>
          <input type="text" id="nu-username" name="username" class="pb-input pb-mono" maxlength="50" pattern="[A-Za-z0-9._]+" placeholder="sales_wayan" required value="<?= esc(old('username', '')) ?>">
        </div>
        <div class="pb-field">
          <label for="nu-phone" class="pb-label"><?= esc(t('fields.phone_number')) ?></label>
          <input type="tel" id="nu-phone" name="phone_number" class="pb-input" maxlength="20" placeholder="0812..." required value="<?= esc(old('phone_number', '')) ?>">
        </div>
      </div>
      <div class="pb-field">
        <label for="nu-role" class="pb-label"><?= esc(t('fields.role_id')) ?></label>
        <select id="nu-role" name="role_id" class="pb-select" required>
          <?php foreach ($roles as $r): ?>
            <option value="<?= (int) $r['id'] ?>" <?= (string) old('role_id', '') === (string) $r['id'] ? 'selected' : '' ?>><?= esc(role_label((string) $r['role_name'])) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <p class="pb-help"><?= esc(t('users.add_password_note')) ?></p>
    </div>
    <div class="pb-dialog-foot">
      <button type="button" class="pb-btn pb-btn-secondary" data-dialog-close><?= esc(t('common.cancel')) ?></button>
      <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('users.add_submit')) ?></button>
    </div>
  </form>
</dialog>

<?= $this->endSection() ?>
