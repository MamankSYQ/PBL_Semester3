(() => {
  'use strict';

  const section = document.querySelector('#owner-payroll-section');
  if (!section) return;

  const monthSelect = document.querySelector('#owner-employee-month');
  const yearSelect = document.querySelector('#owner-employee-year');
  const summaryElement = document.querySelector('#payroll-summary');
  const rowsElement = document.querySelector('#payroll-rows');
  const refreshButton = document.querySelector('#payroll-refresh');
  const generateButton = document.querySelector('#payroll-generate-period');
  const messageElement = document.querySelector('#payroll-message');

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

  const selectedPeriod = () => {
    const now = new Date();
    const month = Number(monthSelect?.value) || now.getMonth() + 1;
    const year = Number(yearSelect?.value) || now.getFullYear();
    const monthText = String(month).padStart(2, '0');
    const lastDay = new Date(year, month, 0).getDate();
    return {
      from: `${year}-${monthText}-01`,
      to: `${year}-${monthText}-${String(lastDay).padStart(2, '0')}`,
      label: `${monthText}/${year}`
    };
  };

  function setMessage(message, isError = false) {
    messageElement.textContent = message || '';
    messageElement.classList.toggle('is-error', isError);
  }

  function setBusy(busy) {
    refreshButton.disabled = busy;
    generateButton.disabled = busy;
  }

  function renderSummary(summary = {}) {
    const cards = [
      ['Jumlah Catatan', Number(summary.jumlah_penggajian || 0).toLocaleString('id-ID')],
      ['Total Gaji Terhitung', rupiah(summary.total_gaji)],
      ['Sudah Dibayar', rupiah(summary.total_dibayar)],
      ['Menunggu Pembayaran', rupiah(summary.total_belum_dibayar)]
    ];

    summaryElement.innerHTML = cards.map(([label, value]) => `
      <article class="payroll-summary-card">
        <span>${escapeHTML(label)}</span>
        <strong>${escapeHTML(value)}</strong>
      </article>
    `).join('');
  }

  function formatDate(value) {
    const parts = String(value || '').split('-').map(Number);
    if (parts.length !== 3 || parts.some(part => !part)) return '—';
    return new Date(parts[0], parts[1] - 1, parts[2]).toLocaleDateString('id-ID', {
      day: '2-digit', month: 'short', year: 'numeric'
    });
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
          Belum ada catatan penggajian pada periode ini. Pastikan gaji harian karyawan sudah diatur dan absensi masuk/keluar telah diverifikasi Admin.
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
          const response = await fetch(apiUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-Token': csrfToken()
            },
            body: JSON.stringify({
              action: 'mark_paid',
              id_penggajian: payrollId,
              metode_pembayaran: method
            })
          });
          const result = await response.json();
          if (!response.ok || !result.ok) {
            throw new Error(result.error || 'Pembayaran gagal dicatat.');
          }
          setMessage('Konfirmasi pembayaran berhasil dicatat.');
          await loadPayroll();
        } catch (error) {
          setMessage(error.message || 'Terjadi kesalahan.', true);
          button.disabled = false;
        }
      });
    });
  }

  async function loadPayroll() {
    setBusy(true);
    setMessage('');
    const period = selectedPeriod();

    try {
      const url = `${apiUrl}?from=${encodeURIComponent(period.from)}&to=${encodeURIComponent(period.to)}`;
      const response = await fetch(url, {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      });
      const result = await response.json();
      if (!response.ok || !result.ok) {
        throw new Error(result.error || 'Gagal mengambil laporan penggajian.');
      }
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

  async function generatePeriod() {
    const period = selectedPeriod();
    const confirmed = window.confirm(
      `Proses catatan gaji untuk periode ${period.label}? Hanya absensi yang memiliki jam masuk/keluar lengkap, kedua verifikasi Admin, status Hadir/Terlambat, dan gaji harian lebih dari Rp0 yang akan diproses. Untuk data historis yang belum memiliki snapshot, sistem memakai tarif gaji harian yang tersimpan saat proses ini dijalankan. Catatan yang sudah ada tidak dibuat ulang.`
    );
    if (!confirmed) return;

    setBusy(true);
    setMessage('Memproses absensi terverifikasi...');
    try {
      const response = await fetch(apiUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-Token': csrfToken()
        },
        body: JSON.stringify({
          action: 'generate_period',
          from: period.from,
          to: period.to
        })
      });
      const result = await response.json();
      if (!response.ok || !result.ok) {
        throw new Error(result.error || 'Gagal memproses periode penggajian.');
      }

      const counts = result.result || {};
      setMessage(
        `Selesai. ${counts.created || 0} catatan baru dibuat, ` +
        `${counts.already_exists || 0} sudah tersedia, ` +
        `${counts.skipped || 0} absensi dilewati.`
      );
      await loadPayroll();
    } catch (error) {
      setMessage(error.message || 'Proses penggajian gagal.', true);
    } finally {
      setBusy(false);
    }
  }

  refreshButton.addEventListener('click', loadPayroll);
  generateButton.addEventListener('click', generatePeriod);
  document.querySelector('#owner-employee-apply')?.addEventListener('click', loadPayroll);
  monthSelect?.addEventListener('change', loadPayroll);
  yearSelect?.addEventListener('change', loadPayroll);

  loadPayroll();
})();
