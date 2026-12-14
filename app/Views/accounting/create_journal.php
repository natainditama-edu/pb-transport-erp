<?= $this->extend('layouts/main') ?>
<?php
/**
 * @var list<array<string, mixed>> $journals
 * @var list<array<string, mixed>> $accounts
 */
?>

<?= $this->section('content') ?>

<div class="pb-page-head">
  <div>
    <h1><?= esc(t('accounting.create_entry_title')) ?></h1>
  </div>
  <div class="pb-page-actions">
    <a href="<?= base_url('accounting/journals') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.back')) ?></a>
  </div>
</div>

<form action="<?= base_url('accounting/journals/store') ?>" method="post" id="manual-journal-form">
  <?= csrf_field() ?>

  <div class="pb-split">
    <section class="pb-card pb-card-elevated" aria-labelledby="je-head-title">
      <div class="pb-card-head">
        <h2 id="je-head-title"><?= esc(t('accounting.journal_items_title')) ?></h2>
        <button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" id="btn-add-jline"><?= esc(t('accounting.add_line_btn')) ?></button>
      </div>

      <div class="pb-form-grid pb-form-grid-3" style="margin-bottom: 1rem;">
        <div class="pb-field">
          <label for="journal_code" class="pb-label"><?= esc(t('accounting.journal_select_label')) ?></label>
          <select id="journal_code" name="journal_code" class="pb-select" required>
            <?php foreach ($journals as $j): ?>
              <option value="<?= esc($j['journal_code']) ?>" <?= $j['journal_code'] === 'MISC' ? 'selected' : '' ?>>
                <?= esc($j['journal_code']) ?> · <?= esc(jrn_name($j)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="pb-field">
          <label for="entry_date" class="pb-label"><?= esc(t('accounting.entry_date_label')) ?></label>
          <input type="text" id="entry_date" name="entry_date" class="pb-input" data-datepicker value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="pb-field">
          <label for="memo" class="pb-label"><?= esc(t('accounting.memo_label')) ?></label>
          <input type="text" id="memo" name="memo" class="pb-input" placeholder="<?= esc(t('accounting.memo_ph')) ?>" required>
        </div>
      </div>

      <div class="pb-table-wrap">
        <table class="pb-table" id="journal-lines-table">
          <thead>
            <tr>
              <th><?= esc(t('accounting.col_account')) ?></th>
              <th><?= esc(t('accounting.col_partner')) ?></th>
              <th><?= esc(t('accounting.col_line_desc')) ?></th>
              <th><?= esc(t('accounting.col_debit')) ?></th>
              <th><?= esc(t('accounting.col_credit')) ?></th>
            </tr>
          </thead>
          <tbody id="journal-lines-body">
            <?php for ($i = 0; $i < 2; $i++): ?>
              <tr>
                <td>
                  <label for="acc-<?= $i ?>" class="sr-only"><?= esc(t('accounting.col_account')) ?></label>
                  <select id="acc-<?= $i ?>" name="account_id[]" class="pb-select" required>
                    <?php foreach ($accounts as $acc): ?>
                      <option value="<?= (int) $acc['id'] ?>" <?= ($i === 0 && $acc['account_code'] === '5102') || ($i === 1 && $acc['account_code'] === '1101') ? 'selected' : '' ?>>
                        <?= esc($acc['account_code']) ?> · <?= esc(acct_name($acc)) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <label for="prt-<?= $i ?>" class="sr-only"><?= esc(t('accounting.col_partner')) ?></label>
                  <input type="text" id="prt-<?= $i ?>" name="partner_label[]" class="pb-input" placeholder="<?= esc(t('common.optional')) ?>">
                </td>
                <td>
                  <label for="dsc-<?= $i ?>" class="sr-only"><?= esc(t('accounting.col_line_desc')) ?></label>
                  <input type="text" id="dsc-<?= $i ?>" name="line_description[]" class="pb-input">
                </td>
                <td>
                  <label for="deb-<?= $i ?>" class="sr-only"><?= esc(t('accounting.col_debit')) ?></label>
                  <input type="text" id="deb-<?= $i ?>" name="debit[]" class="pb-input j-debit" data-currency value="<?= $i === 0 ? '250000' : '0' ?>">
                </td>
                <td>
                  <label for="crd-<?= $i ?>" class="sr-only"><?= esc(t('accounting.col_credit')) ?></label>
                  <input type="text" id="crd-<?= $i ?>" name="credit[]" class="pb-input j-credit" data-currency value="<?= $i === 1 ? '250000' : '0' ?>">
                </td>
              </tr>
            <?php endfor; ?>
          </tbody>
        </table>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1rem;">
        <a href="<?= base_url('accounting/journals') ?>" class="pb-btn pb-btn-secondary"><?= esc(t('common.cancel')) ?></a>
        <button type="submit" id="btn-submit-journal" class="pb-btn pb-btn-primary"><?= esc(t('accounting.post_entry_btn')) ?></button>
      </div>
    </section>

    <aside class="pb-card pb-card-surface" aria-labelledby="je-sum-title">
      <div class="pb-card-head">
        <h2 id="je-sum-title"><?= esc(t('common.total')) ?></h2>
        <span id="je-balance-badge" class="pb-badge pb-badge-success"><?= esc(t('accounting.balanced')) ?></span>
      </div>
      <div class="pb-kv-list">
        <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('accounting.col_debit')) ?></span><span class="pb-price" id="je-sum-debit">Rp 250.000</span></div>
        <div class="pb-kv-row"><span class="pb-muted"><?= esc(t('accounting.col_credit')) ?></span><span class="pb-price" id="je-sum-credit">Rp 250.000</span></div>
      </div>
    </aside>
  </div>
</form>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script nonce="<?= esc(csp_nonce()) ?>">
  document.addEventListener('DOMContentLoaded', function() {
    var tbody = document.getElementById('journal-lines-body');
    var addBtn = document.getElementById('btn-add-jline');
    var badge = document.getElementById('je-balance-badge');
    var submitBtn = document.getElementById('btn-submit-journal');

    function recalcJournal() {
      var dSum = 0;
      var cSum = 0;
      tbody.querySelectorAll('.j-debit').forEach(function(el) {
        dSum += window.pbParseNum(el);
      });
      tbody.querySelectorAll('.j-credit').forEach(function(el) {
        cSum += window.pbParseNum(el);
      });
      document.getElementById('je-sum-debit').textContent = 'Rp ' + window.pbFormatInt(dSum);
      document.getElementById('je-sum-credit').textContent = 'Rp ' + window.pbFormatInt(cSum);

      var ok = dSum > 0 && Math.abs(dSum - cSum) < 1;
      badge.className = ok ? 'pb-badge pb-badge-success' : 'pb-badge pb-badge-error';
      badge.textContent = ok ? window.pbI18n.Balanced : window.pbI18n.Unbalanced;
      submitBtn.disabled = !ok;
    }

    tbody.addEventListener('input', recalcJournal);

    addBtn.addEventListener('click', function() {
      var firstRow = tbody.querySelector('tr');
      if (!firstRow) return;
      var clone = firstRow.cloneNode(true);
      clone.querySelectorAll('input').forEach(function(inp) {
        inp.removeAttribute('id');
        inp.value = inp.classList.contains('j-debit') || inp.classList.contains('j-credit') ? '0' : '';
        if (inp.hasAttribute('data-currency')) {
          inp.addEventListener('input', function() {
            var digits = String(inp.value || '').replace(/\D/g, '');
            inp.value = digits ? window.pbFormatInt(parseInt(digits, 10)) : '';
          });
        }
      });
      tbody.appendChild(clone);
      recalcJournal();
    });

    recalcJournal();
  });
</script>
<?= $this->endSection() ?>