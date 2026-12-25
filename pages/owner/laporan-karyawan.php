<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/hydrate.php';
$u = require_role('Owner');
?>
<!doctype html>
<html lang="id">
  <head>
    <?php washup_bootstrap($u); ?>

    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Laporan Karyawan Owner WASHUP" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Laporan Karyawan | WASHUP</title>
    <link rel="icon" type="image/png" href="../../assets/favicon.png" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Emblema+One&family=Open+Sans:wght@400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="../../css/tokens.css" />
    <link rel="stylesheet" href="../../css/style.css" />
    <link rel="stylesheet" href="../../css/base.css" />
    <link rel="stylesheet" href="../../css/owner.css?v=20261122-owner-period-filters-v8" />
    <link rel="stylesheet" href="../../css/payroll.css?v=20261217-owner-no-migration-v2" />
    <link rel="stylesheet" href="../../css/sidebar-collapse.css" />
    <link rel="stylesheet" href="../../css/compact.css?v=20261216-recent-newest" />
    <link rel="stylesheet" href="../../css/owner-pdf.css?v=20261224-owner-pdf-v5" />
  </head>
  <body class="owner-page owner-employee-page" data-role="Owner" data-page="employees" data-title="Laporan Karyawan" data-logout-id="owner-logout">
    <div class="dashboard-shell">
      <div data-component="sidebar"></div>
      <div class="dashboard-content">
        <div data-component="topbar"></div>
        <main class="dashboard-main admin-main owner-employee-main">
          <section class="dashboard-welcome" aria-labelledby="owner-employee-title">
            <div class="owner-report-title-row">
              <div>
                <p class="eyebrow">RINGKASAN KARYAWAN</p>
                <h2 id="owner-employee-title">Laporan Karyawan</h2>
              </div>
            </div>
          </section>
          <section class="owner-stats-toolbar owner-period-toolbar" aria-label="Filter periode laporan karyawan">
            <div class="owner-stats-filter">
              <label for="owner-employee-month">Periode Bulan</label>
              <select id="owner-employee-month"><option value="">Pilih periode bulan</option></select>
            </div>
            <div class="owner-stats-filter">
              <label for="owner-employee-year">Periode Tahun</label>
              <select id="owner-employee-year"><option value="">Pilih periode tahun</option></select>
            </div>
            <button id="owner-employee-apply" type="button">Terapkan</button>
          </section>
          <section class="summary-grid owner-employee-summary-grid" aria-label="Ringkasan karyawan">
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="users" aria-hidden="true"></div>
              </div>
              <p>Total Karyawan</p>
              <strong id="owner-employee-total">0</strong>
            </article>
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="calendar-check" aria-hidden="true"></div>
              </div>
              <p>Hadir</p>
              <strong id="owner-employee-present">0</strong>
            </article>
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="calendar-x" aria-hidden="true"></div>
              </div>
              <p>Tidak Hadir</p>
              <strong id="owner-employee-absent">0</strong>
            </article>
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="clock-alert" aria-hidden="true"></div>
              </div>
              <p>Terlambat</p>
              <strong id="owner-employee-late">0</strong>
            </article>
          </section>
          <section class="dashboard-section owner-employee-section" aria-labelledby="owner-attendance-title">
            <div class="section-heading">
              <div>
                <p class="eyebrow">DAFTAR DATA BULANAN</p>
                <h2 id="owner-attendance-title">Rekap Kehadiran</h2>
              </div>
            </div>
            <div class="queue-table-wrap owner-employee-table-wrap" tabindex="0">
              <table class="queue-full-table owner-employee-table">
                <caption class="sr-only">Rekap kehadiran</caption>
                <thead>
                  <tr>
                    <th scope="col">KARYAWAN</th>
                    <th scope="col">HADIR</th>
                    <th scope="col">TERLAMBAT</th>
                    <th scope="col">KETERANGAN</th>
                    <th scope="col">ESTIMASI GAJI</th>
                    <th scope="col">INSENTIF LEMBUR</th>
                  </tr>
                </thead>
                <tbody id="owner-attendance-body"></tbody>
              </table>
            </div>
            <div class="queue-empty owner-employee-empty" id="owner-attendance-empty">
              <div class="queue-empty-box" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                  <path fill="currentColor" d="M19 4H5c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 9.5h-4.2c-.4 1.5-1.7 2.5-3.3 2.5s-2.9-1-3.3-2.5H5V6h14v7.5z" />
                </svg>
              </div>
              <h3>Belum ada data.</h3>
              <p>Rekap kehadiran akan tampil di sini.</p>
            </div>
          </section>
          <section class="dashboard-section owner-employee-section owner-employee-detail-section" aria-labelledby="owner-attendance-detail-title">
            <div class="section-heading">
              <div>
                <p class="eyebrow">BUKTI WAKTU KEHADIRAN</p>
                <h2 id="owner-attendance-detail-title">Rincian Kehadiran dan Bukti Jam Masuk/Keluar</h2>
              </div>
            </div>
            <div class="queue-table-wrap owner-employee-table-wrap owner-employee-detail-wrap" tabindex="0">
              <table class="queue-full-table owner-employee-table owner-employee-detail-table">
                <caption class="sr-only">Rincian jam masuk, jam keluar, dan keterangan absensi karyawan bulan ini</caption>
                <thead><tr>
                  <th scope="col">TANGGAL</th><th scope="col">KARYAWAN</th><th scope="col">SHIFT</th>
                  <th scope="col">JAM MASUK</th><th scope="col">JAM KELUAR</th><th scope="col">STATUS</th><th scope="col">KETERANGAN</th>
                </tr></thead>
                <tbody id="owner-attendance-detail-body"></tbody>
              </table>
            </div>
            <div class="queue-empty owner-employee-empty" id="owner-attendance-detail-empty">
              <h3>Belum ada rincian kehadiran.</h3>
              <p>Bukti jam masuk dan keluar akan tampil setelah absensi dicatat.</p>
            </div>
            <p class="owner-payroll-note">Estimasi gaji harian dihitung berdasarkan absensi masuk. Izin, Sakit, dan tanpa absensi masuk tidak memperoleh gaji pada hari tersebut. Insentif lembur mengikuti rumus aplikasi: 1,5% × upah per jam × durasi lembur, dengan upah per jam = gaji harian ÷ durasi shift terjadwal. Catatan pada bagian Penggajian Harian dibuat setelah absensi masuk dan keluar lengkap, keduanya diverifikasi Admin, dan absensi divalidasi Owner.</p>
          </section>

          <section class="dashboard-section owner-employee-section owner-validation-section" id="owner-validation-section" aria-labelledby="owner-validation-title">
            <div class="section-heading owner-payroll-heading">
              <div>
                <p class="eyebrow">VALIDASI OWNER</p>
                <h2 id="owner-validation-title">Validasi Absensi</h2>
                <p class="owner-payroll-description">Owner memvalidasi absensi Hadir/Terlambat yang sudah lengkap dan diverifikasi Admin sebelum catatan gaji dibuat.</p>
              </div>
              <div class="owner-payroll-actions">
                <button type="button" class="secondary-dashboard-button" id="validation-refresh">Perbarui</button>
                <button type="button" class="primary-button dashboard-action" id="validation-validate-all">Validasi Semua</button>
              </div>
            </div>
            <div class="payroll-period-filter" role="group" aria-label="Filter periode">
              <span class="payroll-period-title">Periode</span>
              <div class="payroll-period-modes">
                <button type="button" class="is-active" data-period-mode="month" aria-pressed="true">Bulanan</button>
                <button type="button" data-period-mode="day" aria-pressed="false">Harian</button>
              </div>
              <div class="payroll-period-day" data-period-day hidden>
                <button type="button" class="payroll-period-step" data-period-step="-1" aria-label="Hari sebelumnya">&lsaquo;</button>
                <input type="date" data-period-date aria-label="Pilih tanggal" />
                <button type="button" class="payroll-period-step" data-period-step="1" aria-label="Hari berikutnya">&rsaquo;</button>
                <button type="button" class="payroll-period-today" data-period-today>Hari ini</button>
              </div>
              <span class="payroll-period-label" data-period-label aria-live="polite"></span>
            </div>

            <div class="payroll-summary-grid" id="validation-summary" aria-live="polite">
              <div class="payroll-summary-card"><span>Total Absensi</span><strong>Memuat...</strong></div>
            </div>

            <div class="queue-table-wrap owner-payroll-table-wrap" tabindex="0">
              <table class="queue-full-table owner-validation-table">
                <caption class="sr-only">Validasi absensi karyawan oleh Owner</caption>
                <thead>
                  <tr>
                    <th scope="col">TANGGAL</th>
                    <th scope="col">KARYAWAN</th>
                    <th scope="col">JAM MASUK - KELUAR</th>
                    <th scope="col">STATUS ABSENSI</th>
                    <th scope="col">VERIFIKASI ADMIN</th>
                    <th scope="col">VALIDASI OWNER</th>
                    <th scope="col">AKSI</th>
                  </tr>
                </thead>
                <tbody id="validation-rows">
                  <tr><td colspan="7" class="payroll-empty-cell">Memuat data absensi...</td></tr>
                </tbody>
              </table>
            </div>
            <p class="owner-payroll-footnote">Validasi penggajian hanya tersedia untuk absensi Hadir/Terlambat yang lengkap, telah diverifikasi Admin, dan memiliki gaji harian lebih dari Rp0. Izin, Sakit, atau gaji yang belum diatur tidak menghasilkan catatan gaji.</p>
            <p class="payroll-message" id="validation-message" role="status" aria-live="polite"></p>
          </section>

          <section class="dashboard-section owner-employee-section owner-payroll-section" id="owner-payroll-section" aria-labelledby="owner-payroll-title">
            <div class="section-heading owner-payroll-heading">
              <div>
                <p class="eyebrow">PENCATATAN PEMBAYARAN</p>
                <h2 id="owner-payroll-title">Penggajian Harian</h2>
                <p class="owner-payroll-description">Rekap gaji dari absensi lengkap yang diverifikasi Admin dan diproses melalui validasi Owner.</p>
              </div>
              <div class="owner-payroll-actions">
                <button type="button" class="secondary-dashboard-button" id="payroll-refresh">Perbarui</button>
              </div>
            </div>
            <div class="payroll-period-filter" role="group" aria-label="Filter periode">
              <span class="payroll-period-title">Periode</span>
              <div class="payroll-period-modes">
                <button type="button" class="is-active" data-period-mode="month" aria-pressed="true">Bulanan</button>
                <button type="button" data-period-mode="day" aria-pressed="false">Harian</button>
              </div>
              <div class="payroll-period-day" data-period-day hidden>
                <button type="button" class="payroll-period-step" data-period-step="-1" aria-label="Hari sebelumnya">&lsaquo;</button>
                <input type="date" data-period-date aria-label="Pilih tanggal" />
                <button type="button" class="payroll-period-step" data-period-step="1" aria-label="Hari berikutnya">&rsaquo;</button>
                <button type="button" class="payroll-period-today" data-period-today>Hari ini</button>
              </div>
              <span class="payroll-period-label" data-period-label aria-live="polite"></span>
            </div>

            <div class="payroll-summary-grid" id="payroll-summary" aria-live="polite">
              <div class="payroll-summary-card"><span>Total Gaji</span><strong>Memuat...</strong></div>
            </div>

            <div class="queue-table-wrap owner-payroll-table-wrap" tabindex="0">
              <table class="queue-full-table owner-payroll-table">
                <caption class="sr-only">Riwayat penggajian harian karyawan</caption>
                <thead>
                  <tr>
                    <th scope="col">TANGGAL</th>
                    <th scope="col">KARYAWAN</th>
                    <th scope="col">GAJI POKOK</th>
                    <th scope="col">INSENTIF LEMBUR</th>
                    <th scope="col">POTONGAN</th>
                    <th scope="col">TOTAL</th>
                    <th scope="col">STATUS</th>
                    <th scope="col">PEMBAYARAN</th>
                  </tr>
                </thead>
                <tbody id="payroll-rows">
                  <tr><td colspan="8" class="payroll-empty-cell">Memuat data penggajian...</td></tr>
                </tbody>
              </table>
            </div>
            <p class="owner-payroll-footnote">Catatan gaji dibuat saat Owner memvalidasi absensi yang memenuhi syarat. Tombol konfirmasi hanya mencatat pembayaran yang benar-benar sudah dilakukan; WASHUP tidak mengirim transfer bank secara otomatis.</p>
            <p class="payroll-message" id="payroll-message" role="status" aria-live="polite"></p>
          </section>
          <section class="dashboard-section owner-pdf-card-section" aria-label="Unduh laporan karyawan">
            <div class="owner-pdf-card">
              <div class="owner-pdf-card-copy">
                <p class="eyebrow">EKSPOR LAPORAN</p>
                <h2>Unduh Laporan Karyawan</h2>
                <p>Simpan rekap kehadiran, validasi absensi, dan penggajian sesuai periode yang dipilih dalam format PDF.</p>
              </div>
              <button type="button" class="owner-pdf-button" data-owner-pdf="employees" aria-label="Unduh laporan karyawan sebagai PDF">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4M12 18v-6M9 15l3 3 3-3"/></svg> Unduh PDF
              </button>
            </div>
          </section>
        </main>
        <div data-component="footer"></div>
      </div>
    </div>
    <script src="../../js/components.js?v=20261224-owner-report-layout-v3"></script>
    <script src="../../js/app.js?v=20261216-recent-newest"></script>
    <script src="../../js/payroll.js?v=20261217-owner-no-migration-v2"></script>
    <script src="../../js/owner-pdf-export.js?v=20261224-owner-pdf-v5"></script>
  </body>
</html>
