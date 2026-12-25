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
    <meta name="description" content="Laporan Transaksi Owner WASHUP" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Laporan Transaksi | WASHUP</title>
    <link rel="icon" type="image/png" href="../../assets/favicon.png" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Emblema+One&family=Open+Sans:wght@400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="../../css/tokens.css" />
    <link rel="stylesheet" href="../../css/style.css" />
    <link rel="stylesheet" href="../../css/base.css" />
    <link rel="stylesheet" href="../../css/owner.css" />
    <link rel="stylesheet" href="../../css/sidebar-collapse.css" />
    <link rel="stylesheet" href="../../css/compact.css?v=20261216-recent-newest" />
    <link rel="stylesheet" href="../../css/owner-pdf.css?v=20261224-owner-pdf-v5" />
  </head>
  <body class="owner-page owner-report-page" data-role="Owner" data-page="transactions" data-title="Laporan Transaksi" data-logout-id="owner-logout">
    <div class="dashboard-shell">
      <div data-component="sidebar"></div>

      <div class="dashboard-content">
        <div data-component="topbar"></div>

        <main class="dashboard-main admin-main owner-report-main">
          <section class="dashboard-welcome" aria-labelledby="owner-report-title">
            <div class="owner-report-title-row">
              <div>
                <p class="eyebrow">RINGKASAN USAHA</p>
                <h2 id="owner-report-title">Laporan Transaksi</h2>
              </div>
            </div>
          </section>
          <section class="queue-toolbar owner-report-toolbar">
            <div>
              <label for="owner-report-search">Cari Transaksi</label>
              <input
                id="owner-report-search"
                type="search"
                placeholder="Nomor transaksi, antrean, pelanggan, atau plat..."
              />
            </div>
            <div>
              <label for="owner-report-period">Periode</label>
              <select id="owner-report-period">
                <option value="Semua">Semua</option>
                <option value="Hari Ini">Hari Ini</option>
                <option value="Minggu Ini">Minggu Ini</option>
                <option value="Bulan Ini">Bulan Ini</option>
              </select>
            </div>
          </section>
          <section class="summary-grid owner-report-summary-grid" aria-label="Ringkasan transaksi">
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="receipt" aria-hidden="true"></div>
              </div>
              <p>Total Transaksi</p>
              <strong id="owner-report-total-count">0</strong>
            </article>
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="car-sun" aria-hidden="true"></div>
              </div>
              <p>Kendaraan Shift Pagi</p>
              <strong id="owner-report-shift-morning">0</strong>
            </article>
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="car-moon" aria-hidden="true"></div>
              </div>
              <p>Kendaraan Shift Malam</p>
              <strong id="owner-report-shift-night">0</strong>
            </article>
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="rupiah" aria-hidden="true"></div>
              </div>
              <p>Total Pendapatan</p>
              <strong id="owner-report-revenue">Rp 0</strong>
            </article>
          </section>
          <section class="dashboard-section owner-report-methods">
            <div class="section-heading">
              <div>
                <p class="eyebrow">METODE PEMBAYARAN</p>
                <h2>Rincian Pembayaran Lunas</h2>
              </div>
            </div>
            <div class="owner-payment-method-grid">
              <div>
                <span>Tunai</span>
                <strong id="owner-report-cash">0 transaksi · Rp 0</strong>
              </div>
              <div>
                <span>QRIS</span>
                <strong id="owner-report-qris">0 transaksi · Rp 0</strong>
              </div>
            </div>
          </section>
          <section class="dashboard-section owner-report-table-section">
            <div class="section-heading">
              <div>
                <p class="eyebrow">RINCIAN LAPORAN</p>
                <h2>Daftar Transaksi</h2>
              </div>
            </div>
            <div class="queue-table-wrap owner-report-table-wrap" tabindex="0">
              <table class="queue-full-table owner-report-table">
                <caption class="sr-only">Daftar transaksi</caption>
                <thead>
                  <tr>
                    <th scope="col">NO. TRANSAKSI</th>
                    <th scope="col">TANGGAL/WAKTU</th>
                    <th scope="col">PELANGGAN</th>
                    <th scope="col">PLAT</th>
                    <th scope="col">KENDARAAN</th>
                    <th scope="col">LAYANAN</th>
                    <th scope="col">HARGA</th>
                    <th scope="col">STATUS PENGERJAAN</th>
                    <th scope="col">AKSI</th>
                  </tr>
                </thead>
                <tbody id="owner-report-table-body"></tbody>
              </table>
            </div>
            <div class="queue-empty owner-report-empty" id="owner-report-empty">
              <div class="queue-empty-box" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                  <path
                    fill="currentColor"
                    d="M19 4H5c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 9.5h-4.2c-.4 1.5-1.7 2.5-3.3 2.5s-2.9-1-3.3-2.5H5V6h14v7.5z"
                  />
                </svg>
              </div>
              <h3 id="owner-report-empty-title">Belum ada transaksi.</h3>
              <p id="owner-report-empty-message">Data Transaksi Kasir Akan Tampil Disini</p>
            </div>
            <span class="sr-only" id="owner-report-result-count" hidden>0 data</span>
            <p class="owner-notice" id="owner-report-notice" role="status" aria-live="polite"></p>
          </section>
          <section class="dashboard-section owner-pdf-card-section" aria-label="Unduh laporan transaksi">
            <div class="owner-pdf-card">
              <div class="owner-pdf-card-copy">
                <p class="eyebrow">EKSPOR LAPORAN</p>
                <h2>Unduh Laporan Transaksi</h2>
                <p>Simpan ringkasan dan daftar transaksi sesuai filter yang sedang dipilih dalam format PDF.</p>
              </div>
              <button type="button" class="owner-pdf-button" data-owner-pdf="transactions" aria-label="Unduh laporan transaksi sebagai PDF">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4M12 18v-6M9 15l3 3 3-3"/></svg> Unduh PDF
              </button>
            </div>
          </section>
        </main>
        <div data-component="footer"></div>
      </div>
    </div>

    <dialog class="queue-dialog" id="owner-report-dialog">
      <div class="dialog-heading">
        <div><p class="eyebrow">DETAIL TRANSAKSI</p><h2>Detail Transaksi</h2></div>
        <button class="dialog-close" id="owner-report-dialog-close" type="button" aria-label="Tutup detail transaksi">×</button>
      </div>
      <div class="detail-grid">
        <div><span>Nomor Transaksi</span><strong id="owner-report-detail-transaction">-</strong></div>
        <div><span>Nomor Antrean</span><strong id="owner-report-detail-queue">-</strong></div>
        <div><span>Nama Pelanggan</span><strong id="owner-report-detail-customer">-</strong></div>
        <div><span>Nomor Telepon</span><strong id="owner-report-detail-phone">-</strong></div><div><span>Email</span><strong id="owner-report-detail-email">-</strong></div>
        <div><span>Nomor Plat</span><strong id="owner-report-detail-plate">-</strong></div>
        <div><span>Jenis Kendaraan</span><strong id="owner-report-detail-vehicle">-</strong></div>
        <div><span>Layanan</span><strong id="owner-report-detail-service">-</strong></div>
        <div><span>Harga</span><strong id="owner-report-detail-price">-</strong></div>
        <div><span>Status Pengerjaan</span><strong id="owner-report-detail-service-status">-</strong></div>
        <div><span>Status Pembayaran</span><strong id="owner-report-detail-payment-status">-</strong></div>
        <div><span>Metode Pembayaran</span><strong id="owner-report-detail-payment-method">-</strong></div>
        <div><span>Waktu Transaksi</span><strong id="owner-report-detail-created-at">-</strong></div>
      </div>
    </dialog>
    <script src="../../js/components.js?v=20261224-owner-report-layout-v3"></script>
    <script src="../../js/app.js?v=20261216-recent-newest"></script>
    <script src="../../js/owner-pdf-export.js?v=20261224-owner-pdf-v5"></script>
  </body>
</html>
