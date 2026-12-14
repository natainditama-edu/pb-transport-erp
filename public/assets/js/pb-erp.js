(function () {
  'use strict';

  var i18nNode = document.getElementById('pb-i18n');
  var I18N = {
    locale: 'id',
    processing: 'Memproses...',
    searchRowLabel: 'Cari baris pada tabel',
    searchPlaceholder: 'Cari di tabel ini...',
    rowsLabel: 'Baris:',
    emptyFilter: 'Tidak ada data yang cocok.',
    resetSearch: 'Reset',
    showingZero: '0 / {total}',
    showingRange: '{start}-{end} / {total}',
    pageLabel: '{page}',
    Balanced: 'Balanced',
    Unbalanced: 'Unbalanced',
    daysUnit: 'Hari',
    unitsUnit: 'Unit'
  };
  if (i18nNode) {
    try {
      var parsed = JSON.parse(i18nNode.textContent || '{}');
      Object.keys(parsed).forEach(function (k) {
        I18N[k] = parsed[k];
      });
    } catch (_) {}
  }

  function fmtMsg(tpl, vars) {
    var out = String(tpl || '');
    Object.keys(vars || {}).forEach(function (k) {
      out = out.replace('{' + k + '}', String(vars[k]));
    });
    return out;
  }

  function announce(message) {
    var live = document.getElementById('pb-live-region');
    if (!live) return;
    live.textContent = '';
    window.requestAnimationFrame(function () {
      live.textContent = message;
    });
  }

  // Expose helper so inline calculators parse formatted numbers cleanly.
  window.pbParseNum = function (elOrVal) {
    var raw = typeof elOrVal === 'object' && elOrVal !== null ? elOrVal.value : elOrVal;
    var digits = String(raw || '').replace(/[^\d-]/g, '');
    var n = parseFloat(digits);
    return isNaN(n) ? 0 : n;
  };

  window.pbFormatInt = function (val) {
    var n = Math.round(Number(val) || 0);
    return n.toLocaleString(I18N.locale === 'en' ? 'en-US' : 'id-ID');
  };

  window.pbI18n = I18N;

  // Format integer and currency inputs live with thousand separators.
  function formatNumericInput(input) {
    var raw = String(input.value || '');
    if (raw === '') return;
    var negative = raw.charAt(0) === '-';
    var digits = raw.replace(/\D/g, '');
    if (digits === '') {
      input.value = '';
      return;
    }
    var num = parseInt(digits, 10);
    if (isNaN(num)) return;
    var formatted = num.toLocaleString(I18N.locale === 'en' ? 'en-US' : 'id-ID');
    input.value = (negative ? '-' : '') + formatted;
  }

  document.querySelectorAll('input[data-num], input[data-currency]').forEach(function (inp) {
    if (inp.type === 'number') {
      inp.type = 'text';
    }
    inp.setAttribute('inputmode', 'numeric');
    inp.classList.add('pb-input-num');

    var existingGroup = inp.closest('.pb-input-group');
    if (existingGroup && existingGroup.querySelector('.pb-input-prefix')) {
      existingGroup.classList.add('has-prefix');
    } else if (inp.hasAttribute('data-currency') && !existingGroup) {
      var wrap = document.createElement('div');
      wrap.className = 'pb-input-group has-prefix';
      var prefix = document.createElement('span');
      prefix.className = 'pb-input-prefix';
      prefix.setAttribute('aria-hidden', 'true');
      prefix.textContent = 'Rp';
      inp.parentNode.insertBefore(wrap, inp);
      wrap.appendChild(prefix);
      wrap.appendChild(inp);
    }

    formatNumericInput(inp);
    inp.addEventListener('input', function () {
      formatNumericInput(inp);
    });
  });

  // Initialize DESIGN.md-themed Flatpickr on date and datetime inputs when loaded.
  if (typeof window.flatpickr === 'function') {
    var fpLocale = I18N.locale === 'id' && window.flatpickr.l10ns && window.flatpickr.l10ns.id
      ? window.flatpickr.l10ns.id
      : 'default';

    document.querySelectorAll('input[data-datepicker]').forEach(function (el) {
      var inDialog = Boolean(el.closest('dialog'));
      window.flatpickr(el, {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd M Y',
        allowInput: true,
        locale: fpLocale,
        static: inDialog,
        onReady: function (_, __, instance) {
          if (instance.altInput && el.id) {
            var origId = el.id;
            el.removeAttribute('id');
            instance.altInput.id = origId;
          }
        }
      });
    });

    document.querySelectorAll('input[data-datetimepicker]').forEach(function (el) {
      var inDialog = Boolean(el.closest('dialog'));
      window.flatpickr(el, {
        enableTime: true,
        time_24hr: true,
        dateFormat: 'Y-m-d\\TH:i',
        altInput: true,
        altFormat: 'd M Y, H:i',
        allowInput: true,
        locale: fpLocale,
        static: inDialog,
        onReady: function (_, __, instance) {
          if (instance.altInput && el.id) {
            var origId = el.id;
            el.removeAttribute('id');
            instance.altInput.id = origId;
          }
          instance.element.addEventListener('change', function () {
            el.dispatchEvent(new Event('input', { bubbles: true }));
          });
        }
      });
    });
  }

  // Delegate sidebar drawer, print, and <dialog> open/close triggers.
  var lastSidebarTrigger = null;
  function closeSidebar() {
    if (document.body.classList.contains('is-sidebar-open')) {
      document.body.classList.remove('is-sidebar-open');
      if (lastSidebarTrigger && typeof lastSidebarTrigger.focus === 'function') {
        lastSidebarTrigger.focus();
      }
    }
  }

  document.addEventListener('click', function (e) {
    var sideOpen = e.target.closest('[data-sidebar-open]');
    if (sideOpen) {
      lastSidebarTrigger = sideOpen;
      document.body.classList.add('is-sidebar-open');
      var closeTarget = document.querySelector('[data-sidebar-close]');
      if (closeTarget) closeTarget.focus();
      return;
    }

    if (e.target.closest('[data-sidebar-close]') || e.target.closest('[data-sidebar-backdrop]')) {
      closeSidebar();
      return;
    }

    var printBtn = e.target.closest('[data-print-doc]');
    if (printBtn) {
      window.print();
      return;
    }

    var openBtn = e.target.closest('[data-dialog-open]');
    if (openBtn) {
      var dialogId = openBtn.getAttribute('data-dialog-open');
      var dialog = document.getElementById(dialogId);
      if (dialog && typeof dialog.showModal === 'function') {
        dialog._returnFocus = openBtn;
        dialog.showModal();
      }
      return;
    }

    var closeBtn = e.target.closest('[data-dialog-close]');
    if (closeBtn) {
      var parentDialog = closeBtn.closest('dialog');
      if (parentDialog) parentDialog.close();
      return;
    }

    if (e.target.tagName === 'DIALOG') {
      var rect = e.target.getBoundingClientRect();
      var clickedInDialog =
        rect.top <= e.clientY &&
        e.clientY <= rect.top + rect.height &&
        rect.left <= e.clientX &&
        e.clientX <= rect.left + rect.width;
      if (!clickedInDialog) {
        e.target.close();
      }
    }
  });

  document.querySelectorAll('dialog').forEach(function (dlg) {
    dlg.addEventListener('close', function () {
      if (dlg._returnFocus && typeof dlg._returnFocus.focus === 'function') {
        dlg._returnFocus.focus();
      }
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('input').forEach(function (inp) {
        if (inp._flatpickr && inp._flatpickr.isOpen) {
          inp._flatpickr.close();
        }
      });
      closeSidebar();
      document.querySelectorAll('details[open]').forEach(function (det) {
        det.removeAttribute('open');
        var sum = det.querySelector('summary');
        if (sum) sum.focus();
      });
    }
  });

  document.addEventListener('click', function (e) {
    document.querySelectorAll('details.pb-user-menu[open]').forEach(function (det) {
      if (!det.contains(e.target)) {
        det.removeAttribute('open');
      }
    });
  });

  // Strip thousand separators on submit and guard against double posts.
  // Forms with data-confirm ask first (used for resets and deletes that cannot be undone).
  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var question = form.getAttribute('data-confirm');
      if (question && !window.confirm(question)) {
        e.preventDefault();
        return;
      }

      form.querySelectorAll('input[data-num], input[data-currency]').forEach(function (inp) {
        var clean = String(inp.value || '').replace(/[^\d-]/g, '');
        if (clean !== '') inp.value = clean;
      });

      var btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.hasAttribute('data-no-loading')) {
        btn.setAttribute('aria-busy', 'true');
        var label = btn.getAttribute('data-loading-text') || I18N.processing;
        btn.dataset.originalText = btn.textContent;
        btn.textContent = label;
      }
    });
  });

  // Client-side accessible table search, column sort, and pagination.
  document.querySelectorAll('table[data-pb-table]').forEach(function (table, idx) {
    var tbody = table.querySelector('tbody');
    if (!tbody) return;

    var allRows = Array.prototype.slice.call(tbody.querySelectorAll('tr:not([data-empty-row])'));
    if (allRows.length === 0) return;

    var pageSize = parseInt(table.getAttribute('data-page-size') || '10', 10);
    var currentPage = 1;
    var currentQuery = '';
    var sortCol = -1;
    var sortAsc = true;

    var wrapper = table.closest('.pb-table-wrap') || table.parentElement;
    var controls = document.createElement('div');
    controls.className = 'pb-table-controls pb-no-print';

    var searchId = 'pb-tbl-search-' + idx;
    var searchWrap = document.createElement('div');
    searchWrap.style.flex = '1 1 220px';

    var searchLabel = document.createElement('label');
    searchLabel.setAttribute('for', searchId);
    searchLabel.className = 'sr-only';
    searchLabel.textContent = I18N.searchRowLabel;

    var searchInput = document.createElement('input');
    searchInput.type = 'search';
    searchInput.id = searchId;
    searchInput.className = 'pb-table-search';
    searchInput.placeholder = table.getAttribute('data-search-placeholder') || I18N.searchPlaceholder;

    searchWrap.appendChild(searchLabel);
    searchWrap.appendChild(searchInput);

    var sizeWrap = document.createElement('div');
    sizeWrap.style.display = 'flex';
    sizeWrap.style.alignItems = 'center';
    sizeWrap.style.gap = '6px';

    var sizeId = 'pb-tbl-size-' + idx;
    var sizeLabel = document.createElement('label');
    sizeLabel.setAttribute('for', sizeId);
    sizeLabel.className = 'pb-muted text-xs';
    sizeLabel.textContent = I18N.rowsLabel;

    var sizeSelect = document.createElement('select');
    sizeSelect.id = sizeId;
    sizeSelect.className = 'pb-select';
    sizeSelect.style.width = 'auto';
    [10, 25, 50].forEach(function (n) {
      var opt = document.createElement('option');
      opt.value = String(n);
      opt.textContent = String(n);
      if (n === pageSize) opt.selected = true;
      sizeSelect.appendChild(opt);
    });

    sizeWrap.appendChild(sizeLabel);
    sizeWrap.appendChild(sizeSelect);
    controls.appendChild(searchWrap);
    controls.appendChild(sizeWrap);
    wrapper.parentNode.insertBefore(controls, wrapper);

    var headers = table.querySelectorAll('thead th');
    headers.forEach(function (th, colIdx) {
      if (th.hasAttribute('data-nosort')) return;
      var text = th.textContent.trim();
      if (!text) return;
      th.textContent = '';
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pb-sort-btn';
      btn.innerHTML = '<span>' + text + '</span><span aria-hidden="true" data-sort-ind>↕</span>';
      btn.addEventListener('click', function () {
        if (sortCol === colIdx) {
          sortAsc = !sortAsc;
        } else {
          sortCol = colIdx;
          sortAsc = true;
        }
        headers.forEach(function (h) {
          h.removeAttribute('aria-sort');
          var ind = h.querySelector('[data-sort-ind]');
          if (ind) ind.textContent = '↕';
        });
        th.setAttribute('aria-sort', sortAsc ? 'ascending' : 'descending');
        var activeInd = th.querySelector('[data-sort-ind]');
        if (activeInd) activeInd.textContent = sortAsc ? '↑' : '↓';
        currentPage = 1;
        render();
      });
      th.appendChild(btn);
    });

    var emptyFilterRow = document.createElement('tr');
    emptyFilterRow.setAttribute('data-empty-row', '1');
    emptyFilterRow.hidden = true;
    var emptyTd = document.createElement('td');
    emptyTd.colSpan = Math.max(1, headers.length);
    emptyTd.style.textAlign = 'center';
    emptyTd.style.padding = '24px 16px';
    emptyTd.innerHTML =
      '<p class="pb-muted" style="margin-bottom:8px;">' + I18N.emptyFilter + '</p>' +
      '<button type="button" class="pb-btn pb-btn-secondary pb-btn-sm" data-reset-table>' + I18N.resetSearch + '</button>';
    emptyFilterRow.appendChild(emptyTd);
    tbody.appendChild(emptyFilterRow);

    emptyFilterRow.querySelector('[data-reset-table]').addEventListener('click', function () {
      searchInput.value = '';
      currentQuery = '';
      currentPage = 1;
      render();
      searchInput.focus();
    });

    var footer = document.createElement('div');
    footer.className = 'pb-table-footer pb-no-print';
    var info = document.createElement('div');
    var pager = document.createElement('div');
    pager.className = 'pb-pagination';
    footer.appendChild(info);
    footer.appendChild(pager);
    wrapper.parentNode.insertBefore(footer, wrapper.nextSibling);

    function cellSortValue(row, col) {
      var cell = row.children[col];
      if (!cell) return '';
      var explicit = cell.getAttribute('data-sort-value');
      if (explicit !== null) {
        var expNum = parseFloat(explicit);
        return isNaN(expNum) ? explicit : expNum;
      }
      var raw = cell.textContent.trim();
      var numeric = raw.replace(/[^0-9.-]+/g, '');
      if (raw.indexOf('Rp') !== -1 || /^\+?[0-9.,]+\s*KM$/i.test(raw)) {
        var cleanNum = parseFloat(raw.replace(/[^0-9-]+/g, ''));
        if (!isNaN(cleanNum)) return cleanNum;
      }
      if (/^\d+$/.test(numeric) && raw.length < 10) {
        return parseFloat(numeric);
      }
      return raw.toLowerCase();
    }

    function render() {
      var q = currentQuery.toLowerCase();
      var filtered = allRows.filter(function (row) {
        return q === '' || row.textContent.toLowerCase().indexOf(q) !== -1;
      });

      if (sortCol >= 0) {
        filtered.sort(function (a, b) {
          var va = cellSortValue(a, sortCol);
          var vb = cellSortValue(b, sortCol);
          if (typeof va === 'number' && typeof vb === 'number') {
            return sortAsc ? va - vb : vb - va;
          }
          var sa = String(va);
          var sb = String(vb);
          return sortAsc ? sa.localeCompare(sb) : sb.localeCompare(sa);
        });
      }

      var total = filtered.length;
      var totalPages = Math.max(1, Math.ceil(total / pageSize));
      if (currentPage > totalPages) currentPage = totalPages;

      var start = (currentPage - 1) * pageSize;
      var end = Math.min(total, start + pageSize);

      allRows.forEach(function (r) {
        r.hidden = true;
      });

      if (total === 0) {
        emptyFilterRow.hidden = false;
        info.textContent = fmtMsg(I18N.showingZero, { total: allRows.length });
      } else {
        emptyFilterRow.hidden = true;
        filtered.slice(start, end).forEach(function (r) {
          r.hidden = false;
          tbody.appendChild(r);
        });
        tbody.appendChild(emptyFilterRow);
        info.textContent = fmtMsg(I18N.showingRange, { start: start + 1, end: end, total: total });
      }

      pager.innerHTML = '';
      if (totalPages > 1) {
        for (var p = 1; p <= totalPages; p++) {
          (function (pageNum) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'pb-page-btn';
            b.textContent = String(pageNum);
            b.setAttribute('aria-label', fmtMsg(I18N.pageLabel, { page: pageNum }));
            if (pageNum === currentPage) {
              b.setAttribute('aria-current', 'page');
            }
            b.addEventListener('click', function () {
              currentPage = pageNum;
              render();
            });
            pager.appendChild(b);
          })(p);
        }
      }

      announce(info.textContent);
    }

    searchInput.addEventListener('input', function () {
      currentQuery = searchInput.value.trim();
      currentPage = 1;
      render();
    });

    sizeSelect.addEventListener('change', function () {
      pageSize = parseInt(sizeSelect.value, 10) || 10;
      currentPage = 1;
      render();
    });

    render();
  });
})();
