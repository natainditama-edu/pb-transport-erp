<?php
/**
 * Permission checkboxes grouped by module.
 *
 * @var array<string, list<string>> $permissionGroups
 * @var list<string> $granted
 * @var bool $readonly
 * @var string $idPrefix
 */
?>
<div class="pb-perm-groups">
  <?php foreach ($permissionGroups as $module => $codes): ?>
    <fieldset class="pb-perm-group">
      <legend><?= esc(t('permissions.module_' . $module)) ?></legend>
      <?php foreach ($codes as $code): ?>
        <?php $fid = $idPrefix . '-' . str_replace('.', '-', $code); ?>
        <label class="pb-perm-item" for="<?= esc($fid, 'attr') ?>">
          <input type="checkbox" id="<?= esc($fid, 'attr') ?>" name="permissions[]" value="<?= esc($code, 'attr') ?>"
            <?= in_array($code, $granted, true) ? 'checked' : '' ?> <?= $readonly ? 'disabled' : '' ?>>
          <span>
            <?= esc(t('permissions.' . str_replace('.', '_', $code))) ?>
            <span class="pb-perm-code pb-mono"><?= esc($code) ?></span>
          </span>
        </label>
      <?php endforeach; ?>
    </fieldset>
  <?php endforeach; ?>
</div>
