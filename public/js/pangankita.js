/* PanganKita: perilaku UI bersama (tanpa build step).
   Semua fitur dipasang lewat atribut data-* sehingga view Blade tidak memuat skrip inline. */

(function () {
  'use strict';

  /* ---------------------------------------------------------------- dialog sederhana */

  function wireDialogs() {
    document.addEventListener('click', function (event) {
      var opener = event.target.closest('[data-dialog-open]');
      if (opener) {
        var dialog = document.querySelector(opener.getAttribute('data-dialog-open'));
        if (dialog && typeof dialog.showModal === 'function') {
          dialog._opener = opener;
          dialog.showModal();
        }
        return;
      }
      var closer = event.target.closest('[data-dialog-close]');
      if (closer) {
        var parent = closer.closest('dialog');
        if (parent && parent.open) parent.close();
      }
    });
    document.querySelectorAll('dialog.app-dialog').forEach(function (dialog) {
      dialog.addEventListener('close', function () {
        if (dialog._opener) dialog._opener.focus();
      });
    });
  }

  /* ---------------------------------------------------------------- konfirmasi aksi */

  var confirmDialog = null;

  function buildConfirmDialog() {
    var dialog = document.createElement('dialog');
    dialog.className = 'app-dialog';
    dialog.setAttribute('aria-labelledby', 'app-confirm-title');
    dialog.setAttribute('aria-describedby', 'app-confirm-body');
    dialog.innerHTML =
      '<div class="p-6">' +
      '<h2 id="app-confirm-title" class="text-lg font-semibold text-slate-900"></h2>' +
      '<p id="app-confirm-body" class="mt-2 text-sm text-slate-600"></p>' +
      '<div class="mt-6 flex flex-wrap justify-end gap-2">' +
      '<button type="button" data-answer="no" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>' +
      '<button type="button" data-answer="yes" class="rounded-md px-4 py-2 text-sm font-semibold text-white"></button>' +
      '</div></div>';
    document.body.appendChild(dialog);
    return dialog;
  }

  function askConfirm(source, onYes) {
    if (!confirmDialog) confirmDialog = buildConfirmDialog();
    var dialog = confirmDialog;
    var danger = source.getAttribute('data-confirm-tone') === 'danger';
    var yes = dialog.querySelector('[data-answer="yes"]');
    var no = dialog.querySelector('[data-answer="no"]');

    dialog.querySelector('#app-confirm-title').textContent = source.getAttribute('data-confirm');
    var body = source.getAttribute('data-confirm-body') || '';
    var bodyEl = dialog.querySelector('#app-confirm-body');
    bodyEl.textContent = body;
    bodyEl.hidden = body === '';
    yes.textContent = source.getAttribute('data-confirm-label') || 'Ya, lanjutkan';
    yes.className = 'rounded-md px-4 py-2 text-sm font-semibold text-white ' +
      (danger ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-700 hover:bg-emerald-800');

    function cleanup() {
      yes.removeEventListener('click', onYesClick);
      no.removeEventListener('click', onNoClick);
      dialog.removeEventListener('close', cleanup);
    }
    function onYesClick() {
      cleanup();
      dialog.close();
      onYes();
    }
    function onNoClick() {
      dialog.close();
    }
    yes.addEventListener('click', onYesClick);
    no.addEventListener('click', onNoClick);
    dialog.addEventListener('close', cleanup);
    dialog.addEventListener('close', function restoreFocus() {
      dialog.removeEventListener('close', restoreFocus);
      if (document.activeElement === document.body || dialog.contains(document.activeElement)) {
        source.focus && source.focus();
      }
    });
    dialog.showModal();
    no.focus();
  }

  /* Field wajib untuk satu tombol tertentu (mis. alasan penolakan hanya wajib saat menolak). */
  function checkRequiredFor(source) {
    var selector = source.getAttribute('data-require');
    if (!selector) return true;
    var field = document.querySelector(selector);
    if (!field) return true;
    var min = parseInt(source.getAttribute('data-require-min') || '1', 10);
    var errorId = field.id + '-client-error';
    var existing = document.getElementById(errorId);
    if (field.value.trim().length >= min) {
      if (existing) existing.remove();
      field.removeAttribute('aria-invalid');
      return true;
    }
    if (!existing) {
      existing = document.createElement('p');
      existing.id = errorId;
      existing.className = 'mt-1 text-xs text-rose-700';
      existing.setAttribute('role', 'alert');
      field.insertAdjacentElement('afterend', existing);
    }
    existing.textContent = source.getAttribute('data-require-message') || 'Kolom ini wajib diisi.';
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', errorId);
    field.focus();
    return false;
  }

  function wireConfirm() {
    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (form.getAttribute('data-confirmed') === '1') {
        form.removeAttribute('data-confirmed');
        return;
      }
      var submitter = event.submitter || null;
      var source = submitter && submitter.hasAttribute('data-confirm') ? submitter
        : (form.hasAttribute('data-confirm') ? form : null);
      if (submitter && !checkRequiredFor(submitter)) {
        event.preventDefault();
        return;
      }
      if (!source) return;
      event.preventDefault();
      askConfirm(source, function () {
        form.setAttribute('data-confirmed', '1');
        if (submitter && typeof form.requestSubmit === 'function') form.requestSubmit(submitter);
        else if (typeof form.requestSubmit === 'function') form.requestSubmit();
        else form.submit();
      });
    });
  }

  /* ---------------------------------------------------------------- laci navigasi */

  function wireDrawer() {
    var toggle = document.querySelector('[data-drawer-toggle]');
    var drawer = toggle && document.querySelector(toggle.getAttribute('data-drawer-toggle'));
    if (!drawer) return;
    var panel = drawer.querySelector('[role="dialog"]');
    function focusables() {
      return Array.prototype.slice.call(panel.querySelectorAll('a[href], button:not(:disabled)'));
    }
    function open() {
      drawer.hidden = false;
      toggle.setAttribute('aria-expanded', 'true');
      var list = focusables();
      if (list[0]) list[0].focus();
    }
    function close() {
      drawer.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
      toggle.focus();
    }
    toggle.addEventListener('click', function () {
      if (drawer.hidden) open(); else close();
    });
    drawer.querySelectorAll('[data-drawer-close]').forEach(function (el) {
      el.addEventListener('click', close);
    });
    drawer.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        close();
        return;
      }
      if (event.key === 'Tab') {
        var list = focusables();
        var first = list[0];
        var last = list[list.length - 1];
        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
    });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', function (event) {
      if (event.matches && !drawer.hidden) close();
    });
  }

  /* ---------------------------------------------------------------- tampilkan kata sandi */

  function wirePasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
      var field = document.querySelector(button.getAttribute('data-password-toggle'));
      if (!field) return;
      button.addEventListener('click', function () {
        var show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        button.textContent = show ? 'Sembunyikan' : 'Tampilkan';
      });
    });
  }

  /* ---------------------------------------------------------------- filter tabel di sisi klien */

  function wireTableFilters() {
    document.querySelectorAll('[data-filter-scope]').forEach(function (scope) {
      var table = scope.querySelector(scope.getAttribute('data-filter-scope'));
      if (!table) return;
      var controls = scope.querySelectorAll('[data-filter-key]');
      var rows = table.querySelectorAll('tbody tr[data-filter-text]');
      var empty = scope.querySelector('[data-filter-empty]');
      var count = scope.querySelector('[data-filter-count]');

      function apply() {
        var visible = 0;
        rows.forEach(function (row) {
          var match = true;
          controls.forEach(function (control) {
            var key = control.getAttribute('data-filter-key');
            var value = control.value.trim().toLowerCase();
            if (!value) return;
            if (key === 'text') {
              if (row.getAttribute('data-filter-text').indexOf(value) === -1) match = false;
            } else if ((row.getAttribute('data-' + key) || '') !== value) {
              match = false;
            }
          });
          row.hidden = !match;
          if (match) visible += 1;
        });
        if (empty) empty.hidden = visible > 0 || rows.length === 0;
        if (count) count.textContent = String(visible);
      }

      controls.forEach(function (control) {
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', apply);
      });
      var reset = scope.querySelector('[data-filter-reset]');
      if (reset) {
        reset.addEventListener('click', function () {
          controls.forEach(function (control) { control.value = ''; });
          apply();
          if (controls[0]) controls[0].focus();
        });
      }
    });
  }

  /* ---------------------------------------------------------------- pratinjau masa simpan */

  var LEVELS = {
    expired: ['Expired', 'bg-slate-800 text-white', 'Tanggal sudah lewat. Batch kedaluwarsa tidak dijual.'],
    critical: ['Critical', 'bg-rose-100 text-rose-700', 'Sisa 3 hari atau kurang: masuk prioritas jual.'],
    warning: ['Warning', 'bg-amber-100 text-amber-800', 'Sisa 4 sampai 7 hari: masuk masa peringatan.'],
    normal: ['Normal', 'bg-slate-100 text-slate-700', 'Sisa lebih dari 7 hari.'],
  };

  function wireShelfPreview() {
    document.querySelectorAll('[data-shelf-preview]').forEach(function (box) {
      var field = document.querySelector(box.getAttribute('data-shelf-preview'));
      if (!field) return;
      var today = new Date(box.getAttribute('data-today') + 'T00:00:00Z');
      function render() {
        var daysEl = box.querySelector('[data-preview-days]');
        var levelEl = box.querySelector('[data-preview-level]');
        var noteEl = box.querySelector('[data-preview-note]');
        if (!field.value) {
          daysEl.textContent = 'Pilih tanggal';
          levelEl.innerHTML = '<span class="text-slate-600">–</span>';
          return;
        }
        var target = new Date(field.value + 'T00:00:00Z');
        var days = Math.round((target - today) / 86400000);
        var key = days < 0 ? 'expired' : days <= 3 ? 'critical' : days <= 7 ? 'warning' : 'normal';
        daysEl.textContent = days < 0 ? 'Lewat ' + Math.abs(days) + ' hari' : 'H-' + days;
        var chip = document.createElement('span');
        chip.className = 'status-chip ' + LEVELS[key][1];
        chip.textContent = LEVELS[key][0];
        levelEl.replaceChildren(chip);
        noteEl.textContent = LEVELS[key][2];
      }
      field.addEventListener('input', render);
      field.addEventListener('change', render);
      render();
    });
  }

  /* ---------------------------------------------------------------- pratinjau nomor batch */

  // Hanya pratinjau awalan; nomor urut final diberikan server saat batch disimpan (TD-09).
  function wireBatchNumberPreview() {
    document.querySelectorAll('[data-batch-preview]').forEach(function (box) {
      var select = document.querySelector(box.getAttribute('data-batch-preview'));
      if (!select) return;
      var empty = box.querySelector('[data-batch-empty]');
      var code = box.querySelector('[data-batch-code]');
      var seq = box.querySelector('[data-batch-seq]');
      var source = box.querySelector('[data-batch-source]');
      function render() {
        var option = select.options[select.selectedIndex];
        var prefix = option ? option.getAttribute('data-batch-prefix') : null;
        empty.hidden = !!prefix;
        code.hidden = !prefix;
        seq.hidden = !prefix;
        code.textContent = prefix ? prefix + '-' : '';
        source.textContent = prefix ? 'Kode dari kategori ' + option.getAttribute('data-category') + '. ' : '';
      }
      select.addEventListener('change', render);
      render();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    wireShelfPreview();
    wireBatchNumberPreview();
    wireDialogs();
    wireConfirm();
    wireDrawer();
    wirePasswordToggles();
    wireTableFilters();
  });
})();
