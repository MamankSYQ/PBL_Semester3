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
    <meta name="description" content="Laporan Keuangan Owner WASHUP" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Laporan Keuangan | WASHUP</title>
    <link rel="icon" type="image/png" href="../../assets/favicon.png" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Emblema+One&family=Open+Sans:wght@400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="../../css/tokens.css" />
    <link rel="stylesheet" href="../../css/style.css" />
    <link rel="stylesheet" href="../../css/base.css" />
    <link rel="stylesheet" href="../../css/owner.css?v=20261122-owner-period-filters-v8" />
    <link rel="stylesheet" href="../../css/sidebar-collapse.css" />
    <link rel="stylesheet" href="../../css/compact.css?v=20261216-recent-newest" />
    <link rel="stylesheet" href="../../css/owner-pdf.css?v=20261224-owner-pdf-v5" />
  </head>
  <body class="owner-page owner-finance-page" data-role="Owner" data-page="finance" data-title="Laporan Keuangan" data-logout-id="owner-logout">
    <div class="dashboard-shell">
      <div data-component="sidebar"></div>
      <div class="dashboard-content">
        <div data-component="topbar"></div>
        <main class="dashboard-main admin-main owner-finance-main">
          <section class="dashboard-welcome" aria-labelledby="owner-finance-title">
            <div class="owner-report-title-row">
              <div>
                <p class="eyebrow">RINGKASAN KEUANGAN</p>
                <h2 id="owner-finance-title">Laporan Keuangan</h2>
              </div>
            </div>
          </section>
          <section class="owner-stats-toolbar owner-period-toolbar" aria-label="Filter periode laporan keuangan">
            <div class="owner-stats-filter">
              <label for="owner-finance-month">Periode Bulan</label>
              <select id="owner-finance-month"><option value="">Pilih periode bulan</option></select>
            </div>
            <div class="owner-stats-filter">
              <label for="owner-finance-year">Periode Tahun</label>
              <select id="owner-finance-year"><option value="">Pilih periode tahun</option></select>
            </div>
            <button id="owner-finance-apply" type="button">Terapkan</button>
          </section>
          <section class="summary-grid owner-finance-summary-grid" aria-label="Ringkasan keuangan">
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="cash-in" aria-hidden="true"></div>
              </div>
              <p>Total Pemasukan</p>
              <strong id="owner-finance-income">Rp 0</strong>
            </article>
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="cash-out" aria-hidden="true"></div>
              </div>
              <p>Total Pengeluaran</p>
              <strong id="owner-finance-expense">Rp 0</strong>
            </article>
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="coins" aria-hidden="true"></div>
              </div>
              <p>Saldo Bersih</p>
              <strong id="owner-finance-balance">Rp 0</strong>
            </article>
            <article class="summary-card">
              <div class="summary-card-top">
                <div class="summary-icon-box" data-icon="receipt" aria-hidden="true"></div>
              </div>
              <p>Jumlah Transaksi</p>
              <strong id="owner-finance-count">0</strong>
            </article>
          </section>
          <section class="dashboard-section owner-finance-section" aria-labelledby="owner-income-title">
            <div class="section-heading">
              <div>
                <p class="eyebrow">DAFTAR DATA</p>
                <h2 id="owner-income-title">Rincian Pemasukan</h2>
              </div>
            </div>
            <div class="queue-table-wrap owner-finance-table-wrap" tabindex="0">
              <table class="queue-full-table owner-finance-table">
                <caption class="sr-only">Rincian pemasukan</caption>
                <thead>
                  <tr>
                    <th scope="col">TANGGAL</th>
                    <th scope="col">KETERANGAN</th>
                    <th scope="col">JUMLAH</th>
                    <th scope="col">HARGA</th>
                    <th scope="col">TOTAL HARGA</th>
                  </tr>
                </thead>
                <tbody id="owner-income-body"></tbody>
              </table>
            </div>
            <div class="queue-empty owner-finance-empty" id="owner-income-empty">
              <div class="queue-empty-box" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                  <path fill="currentColor" d="M19 4H5c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 9.5h-4.2c-.4 1.5-1.7 2.5-3.3 2.5s-2.9-1-3.3-2.5H5V6h14v7.5z" />
                </svg>
              </div>
              <h3>Belum ada data.</h3>
              <p>Rincian Pemasukan akan tampil di sini.</p>
            </div>
          </section>
          <section class="dashboard-section owner-finance-section" aria-labelledby="owner-expense-title">
            <div class="section-heading">
              <div>
                <p class="eyebrow">DAFTAR DATA</p>
                <h2 id="owner-expense-title">Rincian Pengeluaran</h2>
              </div>
            </div>
            <div class="queue-table-wrap owner-finance-table-wrap" tabindex="0">
              <table class="queue-full-table owner-finance-table">
                <caption class="sr-only">Rincian pengeluaran</caption>
                <thead>
                  <tr>
                    <th scope="col">TANGGAL</th>
                    <th scope="col">KETERANGAN</th>
                    <th scope="col">JUMLAH BARANG</th>
                    <th scope="col">HARGA</th>
                    <th scope="col">TOTAL HARGA</th>
                  </tr>
                </thead>
                <tbody id="owner-expense-body"></tbody>
              </table>
            </div>
            <div class="queue-empty owner-finance-empty" id="owner-expense-empty">
              <div class="queue-empty-box" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                  <path fill="currentColor" d="M19 4H5c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 9.5h-4.2c-.4 1.5-1.7 2.5-3.3 2.5s-2.9-1-3.3-2.5H5V6h14v7.5z" />
                </svg>
              </div>
              <h3>Belum ada data.</h3>
              <p>Rincian Pengeluaran akan tampil di sini.</p>
            </div>
          </section>
          <section class="dashboard-section owner-pdf-card-section" aria-label="Unduh laporan keuangan">
            <div class="owner-pdf-card">
              <div class="owner-pdf-card-copy">
                <p class="eyebrow">EKSPOR LAPORAN</p>
                <h2>Unduh Laporan Keuangan</h2>
                <p>Simpan ringkasan pemasukan, pengeluaran, dan saldo bersih sesuai periode yang dipilih dalam format PDF.</p>
              </div>
              <button type="button" class="owner-pdf-button" data-owner-pdf="finance" aria-label="Unduh laporan keuangan sebagai PDF">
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
    <script src="../../js/owner-pdf-export.js?v=20261224-owner-pdf-v5"></script>
  </body>
</html>
