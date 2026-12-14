<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var array<string, mixed> $user
 * @var int $minPassword
 */
$fmt = static fn (?string $dt): string => $dt ? date('d/m/Y H:i', strtotime($dt)) : '-';
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('account.title')) ?></h1>
    <p class="pb-page-subtitle"><?= esc(t('account.subtitle')) ?></p>
  </div>
</div>

<div class="pb-split">
  <div class="pb-stack">
    <section class="pb-card pb-card-elevated" aria-labelledby="acc-profile-title">
      <div class="pb-card-head">
        <h2 id="acc-profile-title"><?= esc(t('account.profile_title')) ?></h2>
      </div>
      <form action="<?= base_url('account/profile') ?>" method="post" class="pb-form-grid">
        <?= csrf_field() ?>
        <div class="pb-field">
          <label for="acc-name" class="pb-label"><?= esc(t('fields.full_name')) ?></label>
          <input type="text" id="acc-name" name="full_name" class="pb-input" maxlength="100" autocomplete="name" required value="<?= esc(old('full_name', (string) $user['full_name'])) ?>">
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="acc-username" class="pb-label"><?= esc(t('fields.username')) ?></label>
            <input type="text" id="acc-username" name="username" class="pb-input pb-mono" maxlength="50" autocomplete="username" pattern="[A-Za-z0-9._]+" required value="<?= esc(old('username', (string) $user['username'])) ?>" aria-describedby="acc-username-help">
            <p id="acc-username-help" class="pb-help"><?= esc(t('account.username_help')) ?></p>
          </div>
          <div class="pb-field">
            <label for="acc-phone" class="pb-label"><?= esc(t('fields.phone_number')) ?></label>
            <input type="tel" id="acc-phone" name="phone_number" class="pb-input" maxlength="20" autocomplete="tel" required value="<?= esc(old('phone_number', (string) $user['phone_number'])) ?>">
          </div>
        </div>
        <div>
          <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('account.save_profile')) ?></button>
        </div>
      </form>
    </section>

    <section class="pb-card pb-card-elevated" aria-labelledby="acc-pw-title">
      <div class="pb-card-head">
        <div>
          <h2 id="acc-pw-title"><?= esc(t('account.password_title')) ?></h2>
          <p class="pb-muted text-xs"><?= esc(t('account.password_help', [$minPassword])) ?></p>
        </div>
      </div>
      <form action="<?= base_url('account/password') ?>" method="post" class="pb-form-grid">
        <?= csrf_field() ?>
        <div class="pb-field">
          <label for="acc-pw-current" class="pb-label"><?= esc(t('fields.current_password')) ?></label>
          <input type="password" id="acc-pw-current" name="current_password" class="pb-input" autocomplete="current-password" required>
        </div>
        <div class="pb-form-grid pb-form-grid-2">
          <div class="pb-field">
            <label for="acc-pw-new" class="pb-label"><?= esc(t('fields.new_password')) ?></label>
            <input type="password" id="acc-pw-new" name="new_password" class="pb-input" minlength="<?= (int) $minPassword ?>" maxlength="72" autocomplete="new-password" required>
          </div>
          <div class="pb-field">
            <label for="acc-pw-confirm" class="pb-label"><?= esc(t('fields.confirm_password')) ?></label>
            <input type="password" id="acc-pw-confirm" name="confirm_password" class="pb-input" minlength="<?= (int) $minPassword ?>" maxlength="72" autocomplete="new-password" required>
          </div>
        </div>
        <div>
          <button type="submit" class="pb-btn pb-btn-primary"><?= esc(t('account.change_password')) ?></button>
        </div>
      </form>
    </section>
  </div>

  <section class="pb-card" aria-labelledby="acc-info-title">
    <div class="pb-card-head">
      <h2 id="acc-info-title"><?= esc(t('account.info_title')) ?></h2>
    </div>
    <dl class="pb-detail-list">
      <dt><?= esc(t('fields.role_id')) ?></dt>
      <dd><span class="pb-badge pb-badge-promo"><?= esc(role_label((string) $user['role_name'])) ?></span></dd>
      <dt><?= esc(t('users.col_last_login')) ?></dt>
      <dd><?= esc($fmt($user['last_login_at'] ?? null)) ?></dd>
      <dt><?= esc(t('common.created_at')) ?></dt>
      <dd><?= esc($fmt($user['created_at'] ?? null)) ?></dd>
    </dl>
  </section>
</div>

<?= $this->endSection() ?>
