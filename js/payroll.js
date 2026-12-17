(() => {
  'use strict';

  const section = document.querySelector('#owner-payroll-section');
  if (!section) return;

  const monthSelect = document.querySelector('#owner-employee-month');
  const yearSelect = document.querySelector('#owner-employee-year');

  // Penggajian harian
  const summaryElement = document.querySelector('#payroll-summary');
  const rowsElement = document.querySelector('#payroll-rows');
  const refreshButton = document.querySelector('#payroll-refresh');
  const messageElement = document.querySelector('#payroll-message');

  // Validasi absensi oleh Owner
  const validationSection = document.querySelector('#owner-validation-section');
  const validationSummary = document.querySelector('#validation-summary');
  const validationRows = document.querySelector('#validation-rows');
  const validationRefresh = document.querySelector('#validation-refresh');
  const validationAll = document.querySelector('#validation-validate-all');
  const validationMessage = document.querySelector('#validation-message');

  const apiUrl = `${window.WASHUP_ROOT || ''}/api/payroll.php`;
  const csrfToken = () => window.WASHUP_CSRF ||
    document.querySelector('meta[name="csrf-token"]')?.content || '';

  const rupiah = value => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0
  }).format(Number(value || 0));

  const escapeHTML = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
  })[char]);

  const pad = value => String(value).padStart(2, '0');
  const toISODate = date => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
  const parseISODate = value => {
    const parts = String(value || '').split('-').map(Number);
    if (parts.length !== 3 || parts.some(part => !part)) return null;
    return new Date(parts[0], parts[1] - 1, parts[2]);
  };

  // ---------------------------------------------------------------------------
  // Filter periode (Bulanan / Harian) - dipakai bersama oleh Validasi dan Penggajian.
  // ---------------------------------------------------------------------------
  const periodState = { mode: 'month', date: toISODate(new Date()) };
  const filterElements = [...document.querySelectorAll('.payroll-period-filter')];

  const selectedPeriod = () => {
    if (periodState.mode === 'day') {
      const day = parseISODate(periodState.date) || new Date();
      const iso = toISODate(day);
      return {
        mode: 'day',
        from: iso,
        to: iso,
        label: day.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
        short: day.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
      };
    }

    const now = new Date();
    const month = Number(monthSelect?.value) || now.getMonth() + 1;
    const year = Number(yearSelect?.value) || now.getFullYear();
    const lastDay = new Date(year, month, 0).getDate();
    const monthName = new Date(year, month - 1, 1).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
    return {
      mode: 'month',
      from: `${year}-${pad(month)}-01`,
      to: `${year}-${pad(month)}-${pad(lastDay)}`,
      label: monthName,
      short: `${pad(month)}/${year}`
    };
  };

  function renderFilters() {
    const period = selectedPeriod();
    filterElements.forEach(filter => {
      filter.querySelectorAll('[data-period-mode]').forEach(button => {
        const active = button.dataset.periodMode === periodState.mode;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', String(active));
      });
      const day = filter.querySelector('[data-period-day]');
      if (day) day.hidden = periodState.mode !== 'day';
      const input = filter.querySelector('[data-period-date]');
      if (input && input.value !== periodState.date) input.value = periodState.date;
      const label = filter.querySelector('[data-period-label]');
      if (label) label.textContent = `Menampilkan: ${period.label}`;
    });
  }

  function shiftDay(offset) {
    const day = parseISODate(periodState.date) || new Date();
    day.setDate(day.getDate() + offset);
    periodState.date = toISODate(day);
  }

  function onPeriodChanged() {
    renderFilters();
    loadValidation();
    loadPayroll();
  }

  filterElements.forEach(filter => {
    filter.querySelectorAll('[data-period-mode]').forEach(button => {
      button.addEventListener('click', () => {
        if (periodState.mode === button.dataset.periodMode) return;
        periodState.mode = button.dataset.periodMode;
        onPeriodChanged();
      });
    });
    filter.querySelector('[data-period-date]')?.addEventListener('change', event => {
      // Input dikosongkan: pertahankan tanggal sebelumnya.
      if (!parseISODate(event.target.value)) { event.target.value = periodState.date; return; }
      periodState.date = event.target.value;
      onPeriodChanged();
    });
    filter.querySelectorAll('[data-period-step]').forEach(button => {
      button.addEventListener('click', () => {
        shiftDay(Number(button.dataset.periodStep));
        onPeriodChanged();
      });
    });
    filter.querySelector('[data-period-today]')?.addEventListener('click', () => {
      periodState.date = toISODate(new Date());
      onPeriodChanged();
    });
  });

  // Mengubah filter bulan/tahun di bagian atas halaman berarti kembali ke tampilan bulanan.
  const onMonthYearChanged = () => {
    periodState.mode = 'month';
    onPeriodChanged();
  };
  monthSelect?.addEventListener('change', onMonthYearChanged);
  yearSelect?.addEventListener('change', onMonthYearChanged);
  document.querySelector('#owner-employee-apply')?.addEventListener('click', onMonthYearChanged);

  // ---------------------------------------------------------------------------
  // Utilitas umum
  // ---------------------------------------------------------------------------
  function setText(element, message, isError = false) {
    if (!element) return;
    element.textContent = message || '';
    element.classList.toggle('is-error', isError);
  }

  const setMessage = (message, isError = false) => setText(messageElement, message, isError);
  const setValidationMessage = (message, isError = false) => setText(validationMessage, message, isError);

  async function apiRequest(url, options = {}) {
    const response = await fetch(url, {
      credentials: 'same-origin',
      ...options,
      headers: { 'Accept': 'application/json', ...(options.headers || {}) }
    });
    const result = await response.json();
    if (!response.ok || !result.ok) {
      throw new Error(result.error || 'Permintaan gagal diproses.');
    }
    return result;
  }

  const apiPost = payload => apiRequest(apiUrl, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken() },
    body: JSON.stringify(payload)
  });

  function formatDate(value) {
    const date = parseISODate(String(value || '').slice(0, 10));
    if (!date) return '—';
    return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
  }

  function formatTime(value) {
    const text = String(value || '');
    return /^\d{1,2}:\d{2}/.test(text) ? text.slice(0, 5) : '—';
  }

  function formatDateTime(value) {
    const date = new Date(String(value || '').replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return '';
    return date.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  }

  function summaryMarkup(cards) {
    return cards.map(([label, value]) => `
      <article class="payroll-summary-card">
        <span>${escapeHTML(label)}</span>
        <strong>${escapeHTML(value)}</strong>
      </article>
    `).join('');
  }

  // ---------------------------------------------------------------------------
  // Penggajian harian
  // ---------------------------------------------------------------------------
  function setBusy(busy) {
    refreshButton.disabled = busy;
  }

  function renderSummary(summary = {}) {
    summaryElement.innerHTML = summaryMarkup([
      ['Jumlah Catatan', Number(summary.jumlah_penggajian || 0).toLocaleString('id-ID')],
      ['Total Gaji Terhitung', rupiah(summary.total_gaji)],
      ['Sudah Dibayar', rupiah(summary.total_dibayar)],
      ['Menunggu Pembayaran', rupiah(summary.total_belum_dibayar)]
    ]);
  }

  function statusMarkup(status) {
    if (status === 'Dibayar') {
      return '<span class="payroll-status paid">Dibayar</span>';
    }
    if (status === 'Dibatalkan') {
      return '<span class="payroll-status cancelled">Dibatalkan</span>';
    }
    return '<span class="payroll-status pending">Menunggu Pembayaran</span>';
  }

  function paymentMarkup(item) {
    if (item.status_pembayaran === 'Dibayar') {
      const method = item.metode_pembayaran ? ` · ${escapeHTML(item.metode_pembayaran)}` : '';
      return `Tercatat${method}`;
    }
    if (item.status_pembayaran === 'Dibatalkan') return '—';

    return `
      <div class="payroll-payment-controls">
        <select class="payroll-method" aria-label="Metode pembayaran">
          <option value="Tunai">Tunai</option>
          <option value="Transfer">Transfer</option>
          <option value="Lainnya">Lainnya</option>
        </select>
        <button type="button" data-payroll-paid="${Number(item.id_penggajian)}">
          Catat Dibayar
        </button>
      </div>
    `;
  }

  function renderRows(items = []) {
    if (!items.length) {
      rowsElement.innerHTML = `
        <tr><td colspan="8" class="payroll-empty-cell">
          Belum ada catatan penggajian pada periode ini. Pastikan gaji harian karyawan sudah diatur, absensi masuk/keluar telah diverifikasi Admin, dan absensi sudah divalidasi Owner.
        </td></tr>
      `;
      return;
    }

    rowsElement.innerHTML = items.map(item => `
      <tr>
        <td>${escapeHTML(formatDate(item.tanggal_kerja))}</td>
        <td>${escapeHTML(item.nama_karyawan)}</td>
        <td>${rupiah(item.gaji_pokok)}</td>
        <td>${rupiah(item.insentif_lembur)}</td>
        <td>${rupiah(item.potongan)}</td>
        <td><strong>${rupiah(item.total_gaji)}</strong></td>
        <td>${statusMarkup(item.status_pembayaran)}</td>
        <td>${paymentMarkup(item)}</td>
      </tr>
    `).join('');

    rowsElement.querySelectorAll('[data-payroll-paid]').forEach(button => {
      button.addEventListener('click', async () => {
        const payrollId = Number(button.dataset.payrollPaid);
        const method = button.closest('tr').querySelector('.payroll-method').value;
        const confirmed = window.confirm(
          'Pastikan gaji untuk tanggal kerja ini benar-benar sudah dibayarkan kepada karyawan. WASHUP hanya akan mencatat konfirmasi, bukan mengirim transfer. Lanjutkan?'
        );
        if (!confirmed) return;

        button.disabled = true;
        try {
          await apiPost({
            action: 'mark_paid',
            id_penggajian: payrollId,
            metode_pembayaran: method
          });
          setMessage('Konfirmasi pembayaran berhasil dicatat.');
          await loadPayroll({ keepMessage: true });
        } catch (error) {
          setMessage(error.message || 'Terjadi kesalahan.', true);
          button.disabled = false;
        }
      });
    });
  }

  async function loadPayroll(options = {}) {
    setBusy(true);
    // Pesan hasil aksi (mis. pembayaran dicatat) dipertahankan saat data dimuat ulang.
    if (options.keepMessage !== true) setMessage('');
    const period = selectedPeriod();

    try {
      const url = `${apiUrl}?from=${encodeURIComponent(period.from)}&to=${encodeURIComponent(period.to)}`;
      const result = await apiRequest(url);
      renderSummary(result.summary);
      renderRows(result.items);
    } catch (error) {
      summaryElement.innerHTML = '<article class="payroll-summary-card"><span>Penggajian</span><strong>Gagal dimuat</strong></article>';
      rowsElement.innerHTML = `<tr><td colspan="8" class="payroll-empty-cell">${escapeHTML(error.message)}</td></tr>`;
      setMessage(error.message || 'Gagal mengambil laporan.', true);
    } finally {
      setBusy(false);
    }
  }

  // ---------------------------------------------------------------------------
  // Validasi absensi oleh Owner
  // ---------------------------------------------------------------------------
  let pendingValidationCount = 0;

  function setValidationBusy(busy) {
    if (!validationSection) return;
    validationRefresh.disabled = busy;
    validationAll.disabled = busy || pendingValidationCount === 0;
    validationRows.querySelectorAll('[data-validate-attendance]').forEach(button => { button.disabled = busy; });
  }

  function renderValidationSummary(summary = {}) {
    pendingValidationCount = Number(summary.menunggu_validasi || 0);
    validationSummary.innerHTML = summaryMarkup([
      ['Total Absensi', Number(summary.total || 0).toLocaleString('id-ID')],
      ['Menunggu Admin (layak gaji)', Number(summary.menunggu_admin || 0).toLocaleString('id-ID')],
      ['Menunggu Validasi Owner', pendingValidationCount.toLocaleString('id-ID')],
      ['Sudah Diproses', Number(summary.terproses || 0).toLocaleString('id-ID')]
    ]);
    validationAll.textContent = pendingValidationCount > 0
      ? `Validasi Semua (${pendingValidationCount})`
      : 'Validasi Semua';
    validationAll.disabled = pendingValidationCount === 0;
  }

  const isLeave = item => ['Izin', 'Sakit'].includes(item.status_absensi);

  function adminMarkup(item) {
    if (item.admin_verified) {
      return '<span class="payroll-status paid">Terverifikasi</span>';
    }
    const waitingCheckout = !isLeave(item) && !item.jam_keluar;
    return `<span class="payroll-status muted">${waitingCheckout ? 'Belum absen keluar' : 'Belum diverifikasi'}</span>`;
  }

  function ownerMarkup(item) {
    if (item.ada_penggajian) {
      const at = formatDateTime(item.penggajian_dibuat_at);
      return `<span class="payroll-status paid">Sudah Diproses</span>${at ? `<small class="payroll-status-time">${escapeHTML(at)}</small>` : ''}`;
    }
    if (item.siap_validasi) return '<span class="payroll-status pending">Menunggu Validasi</span>';
    if (!item.eligible_for_payroll) {
      return `<span class="payroll-status muted">${escapeHTML(item.alasan_tidak_digaji || 'Tidak menghasilkan gaji')}</span>`;
    }
    return '—';
  }

  function actionMarkup(item) {
    if (item.ada_penggajian) return 'Gaji tercatat';
    if (item.siap_validasi) {
      return `<button type="button" class="payroll-row-button" data-validate-attendance="${Number(item.id_absensi)}">Validasi</button>`;
    }
    if (!item.eligible_for_payroll) return '—';
    return '<span class="payroll-hint">Menunggu Admin</span>';
  }

  function renderValidationRows(items = []) {
    if (!items.length) {
      validationRows.innerHTML = `
        <tr><td colspan="7" class="payroll-empty-cell">
          Belum ada absensi pada periode ini.
        </td></tr>
      `;
      return;
    }

    validationRows.innerHTML = items.map(item => `
      <tr>
        <td>${escapeHTML(formatDate(item.tanggal_absensi))}</td>
        <td>${escapeHTML(item.nama_karyawan)}<small class="payroll-status-time">${escapeHTML([item.role, item.nama_shift].filter(Boolean).join(' · '))}</small></td>
        <td class="payroll-nowrap">${item.jam_masuk || item.jam_keluar ? `${escapeHTML(formatTime(item.jam_masuk))} - ${escapeHTML(formatTime(item.jam_keluar))}` : '—'}</td>
        <td>${escapeHTML(item.status_kehadiran || item.status_absensi)}</td>
        <td>${adminMarkup(item)}</td>
        <td>${ownerMarkup(item)}</td>
        <td>${actionMarkup(item)}</td>
      </tr>
    `).join('');

    validationRows.querySelectorAll('[data-validate-attendance]').forEach(button => {
      button.addEventListener('click', () => validateOne(Number(button.dataset.validateAttendance), button));
    });
  }

  async function loadValidation(options = {}) {
    if (!validationSection) return;
    setValidationBusy(true);
    if (options.keepMessage !== true) setValidationMessage('');
    const period = selectedPeriod();

    try {
      const url = `${apiUrl}?view=validation&from=${encodeURIComponent(period.from)}&to=${encodeURIComponent(period.to)}`;
      const result = await apiRequest(url);
      renderValidationSummary(result.summary);
      renderValidationRows(result.items);
    } catch (error) {
      pendingValidationCount = 0;
      validationSummary.innerHTML = '<article class="payroll-summary-card"><span>Validasi Absensi</span><strong>Gagal dimuat</strong></article>';
      validationRows.innerHTML = `<tr><td colspan="7" class="payroll-empty-cell">${escapeHTML(error.message)}</td></tr>`;
      setValidationMessage(error.message || 'Gagal mengambil data validasi.', true);
    } finally {
      setValidationBusy(false);
    }
  }

  async function validateOne(attendanceId, button) {
    const confirmed = window.confirm(
      'Validasi absensi ini? Setelah divalidasi, absensi tidak dapat diubah lagi dan catatan gaji harian akan dibuat bila memenuhi syarat.'
    );
    if (!confirmed) return;

    button.disabled = true;
    try {
      const response = await apiPost({ action: 'validate_attendance', id_absensi: attendanceId });
      const result = response.result || {};
      setValidationMessage(
        result.already_validated
          ? 'Absensi ini sudah memiliki catatan penggajian.'
          : 'Absensi berhasil divalidasi dan catatan gaji dibuat.'
      );
      await Promise.all([loadValidation({ keepMessage: true }), loadPayroll()]);
    } catch (error) {
      setValidationMessage(error.message || 'Validasi gagal.', true);
      button.disabled = false;
    }
  }

  async function validateAll() {
    const period = selectedPeriod();
    const scope = period.mode === 'day' ? `tanggal ${period.short}` : `periode ${period.short}`;
    const confirmed = window.confirm(
      `Validasi ${pendingValidationCount} absensi yang sudah diverifikasi Admin pada ${scope}? Setelah divalidasi, absensi tidak dapat diubah lagi dan catatan gaji harian akan dibuat bila memenuhi syarat.`
    );
    if (!confirmed) return;

    setValidationBusy(true);
    setValidationMessage('Memvalidasi absensi...');
    try {
      const result = await apiPost({ action: 'validate_period', from: period.from, to: period.to });
      const counts = result.result || {};
      setValidationMessage(
        `Selesai. ${counts.validated || 0} absensi divalidasi, ` +
        `${counts.already_validated || 0} sudah diproses, ` +
        `${counts.not_eligible || 0} tidak memenuhi syarat gaji.`
      );
      await Promise.all([loadValidation({ keepMessage: true }), loadPayroll()]);
    } catch (error) {
      setValidationMessage(error.message || 'Validasi gagal.', true);
    } finally {
      setValidationBusy(false);
    }
  }

  refreshButton.addEventListener('click', loadPayroll);
  validationRefresh?.addEventListener('click', loadValidation);
  validationAll?.addEventListener('click', validateAll);

  renderFilters();
  loadValidation();
  loadPayroll();
})();
