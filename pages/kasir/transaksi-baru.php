<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/hydrate.php';
$u = require_role('Kasir');
?>
<!doctype html>
<html lang="id">
  <head>
    <?php washup_bootstrap($u); ?>

    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Transaksi Baru WASHUP - Sistem Informasi Car Wash" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Transaksi Baru | WASHUP</title>
    <link rel="icon" type="image/png" href="../../assets/favicon.png" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Emblema+One&family=Open+Sans:wght@400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="../../css/tokens.css" />
    <link rel="stylesheet" href="../../css/style.css" />
    <link rel="stylesheet" href="../../css/base.css" />
    <link rel="stylesheet" href="../../css/kasir.css?v=20261211-print-clean" />
    <link rel="stylesheet" href="../../css/sidebar-collapse.css" />
    <link rel="stylesheet" href="../../css/compact.css?v=20261216-recent-newest" />
  </head>
  <body class="kasir-transaction-page kasir-dashboard-page kasir-page" data-role="Kasir" data-page="new-transaction" data-title="Transaksi Kasir" data-footer="Transaksi Baru" data-logout-id="kasir-dashboard-logout">
    <div class="dashboard-shell">
      <div data-component="sidebar"></div>
      <div class="dashboard-content">
        <div data-component="topbar"></div>
<main class="dashboard-main kasir-main transaction-main">
          <section class="transaction-heading" aria-labelledby="transaction-title">
            <p class="eyebrow" id="transaction-eyebrow">RINGKASAN PENGERJAAN</p>
            <h2 id="transaction-title">Data Transaksi</h2>
          </section>

          <div class="transaction-layout" id="transaction-layout">
            <form class="transaction-form" id="transaction-form" novalidate>
              <section class="form-section" aria-labelledby="customer-title">
                <div class="form-section-heading">
                  <span class="form-section-number">01</span>
                  <div>
                    <p class="eyebrow">DATA PELANGGAN</p>
                    <h3 id="customer-title">Informasi Pelanggan</h3>
                  </div>
                </div>
                <div class="form-grid">
                  <div class="form-field">
                    <label for="customer-name">Nama Pelanggan</label>
                    <input id="customer-name" name="customerName" type="text" placeholder="Masukkan Nama Pelanggan" autocomplete="name" />
                    <p class="field-error" id="customer-name-error" aria-live="polite"></p>
                  </div>
                  <div class="form-field has-suggest">
                    <label for="customer-phone">Nomor Telepon</label>
                    <input id="customer-phone" name="customerPhone" type="tel" inputmode="numeric" pattern="[0-9]{10,13}" placeholder="Masukkan Nomor Telepon" autocomplete="off" maxlength="13" />
                    <div class="customer-suggest" id="customer-suggest" role="listbox" aria-label="Pelanggan terdaftar" hidden></div>
                    <p class="field-error" id="customer-phone-error" aria-live="polite"></p>
                  </div>
                  <div class="form-field form-field-wide">
                    <label for="customer-email">Email</label>
                    <input id="customer-email" name="customerEmail" type="email" placeholder="Masukkan Email" autocomplete="email" maxlength="255" />
                    <p class="field-error" id="customer-email-error" aria-live="polite"></p>
                  </div>
                </div>
              </section>

              <section class="form-section" aria-labelledby="vehicle-title">
                <div class="form-section-heading">
                  <span class="form-section-number">02</span>
                  <div>
                    <p class="eyebrow">DATA KENDARAAN</p>
                    <h3 id="vehicle-title">Informasi Kendaraan</h3>
                  </div>
                </div>
                <div class="form-grid">
                  <div class="form-field">
                    <label for="plate-number">Nomor Plat</label>
                    <input id="plate-number" name="plateNumber" type="text" placeholder="Masukkan Nomor Plat" autocapitalize="characters" />
                    <p class="field-error" id="plate-number-error" aria-live="polite"></p>
                  </div>
                  <div class="form-field">
                    <label for="vehicle-type">Jenis Kendaraan</label>
                    <select id="vehicle-type" name="vehicleType">
                      <option value="">Pilih Jenis Kendaraan</option>
                      <option value="Mobil">Mobil</option>
                      <option value="Motor">Motor</option>
                    </select>
                    <p class="field-error" id="vehicle-type-error" aria-live="polite"></p>
                  </div>
                </div>
              </section>

              <section class="form-section" aria-labelledby="service-title">
                <div class="form-section-heading">
                  <span class="form-section-number">03</span>
                  <div>
                    <p class="eyebrow">LAYANAN</p>
                    <h3 id="service-title">Pilih Layanan Pencucian</h3>
                  </div>
                </div>
                <div class="form-field">
                  <label for="service-select">Layanan</label>
                  <select id="service-select" name="service" disabled>
                    <option value="">Pilih jenis kendaraan terlebih dahulu</option>
                  </select>
                  <p class="field-error" id="service-error" aria-live="polite"></p>
                </div>
                <div class="price-preview" aria-live="polite">
                  <span>Harga Layanan</span>
                  <strong id="price-preview">Rp 0</strong>
                </div>
              </section>

              <p class="transaction-error" id="transaction-error" role="alert" aria-live="polite"></p>
              <div class="form-actions">
                <button class="secondary-dashboard-button" id="cancel-transaction" type="button">Batal</button>
                <button class="primary-button dashboard-action" type="submit">Simpan Transaksi</button>
              </div>
            </form>

            <aside class="transaction-summary" aria-labelledby="summary-title">
              <p class="eyebrow">PRATINJAU</p>
              <h3 id="summary-title">Ringkasan Transaksi</h3>
              <dl class="summary-list">
                <div><dt>Pelanggan</dt><dd id="summary-customer">-</dd></div>
                <div><dt>Nomor Plat</dt><dd id="summary-plate">-</dd></div>
                <div><dt>Kendaraan</dt><dd id="summary-vehicle">-</dd></div>
                <div><dt>Layanan</dt><dd id="summary-service">-</dd></div>
                <div><dt>Harga</dt><dd id="summary-price">Rp 0</dd></div>
              </dl>
              <div class="summary-hint">Nomor antrean dibuat saat transaksi disimpan.</div>
            </aside>
          </div>

          <section class="transaction-result" id="transaction-result" aria-live="polite" hidden>
            <article class="receipt-card" aria-label="Struk transaksi WASHUP">
              <header class="receipt-brand">
                <span class="receipt-brand-name">WASHUP</span>
                <p>Maju Bersama Car Wash 2 · Kota Malang</p>
                <span class="receipt-caption">STRUK TRANSAKSI</span>
              </header>

              <div class="receipt-queue-box">
                <div class="receipt-queue-meta">
                  <span class="receipt-mini-label">NOMOR ANTREAN</span>
                  <p><span class="receipt-clock" aria-hidden="true">◷</span> <span id="result-service-status">Menunggu</span></p>
                </div>
                <strong class="receipt-queue-number" id="result-queue-number">01</strong>
              </div>

              <div class="receipt-details">
                <div><span>No. transaksi</span><strong id="result-transaction-number">-</strong></div>
                <div><span>Tanggal</span><strong id="receipt-date">-</strong></div>
                <div><span>Kasir</span><strong id="receipt-cashier">Kasir</strong></div>
              </div>

              <div class="receipt-divider"></div>
              <div class="receipt-details receipt-customer-details">
                <div><span>Pelanggan</span><strong id="result-customer">-</strong></div>
                <div><span>Nomor telepon</span><strong id="receipt-phone">-</strong></div><div><span>Email</span><strong id="receipt-email">-</strong></div>
                <div><span>Nomor plat</span><strong id="receipt-plate">-</strong></div>
                <div><span>Jenis kendaraan</span><strong id="result-vehicle">-</strong></div>
              </div>

              <div class="receipt-service-block">
                <span class="receipt-mini-label">LAYANAN PENCUCIAN</span>
                <div class="receipt-service-line">
                  <strong id="result-service">-</strong>
                  <span id="receipt-service-price">Rp 0</span>
                </div>
                <p id="receipt-service-detail">1 × Rp 0</p>
              </div>

              <div class="receipt-total-row">
                <span>Total tagihan</span>
                <strong id="result-price">Rp 0</strong>
              </div>
              <div class="receipt-payment-row">
                <span>Status pembayaran</span>
                <strong id="result-payment-status">Belum Dibayar</strong>
              </div>
              <p class="receipt-note">Struk ini adalah bukti transaksi, bukan bukti pembayaran.</p>
              <p class="receipt-thanks">Terima kasih telah memilih WASHUP.</p>
            </article>

            <aside class="receipt-action-card" aria-labelledby="receipt-action-title">
              <div class="receipt-success-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="m5 12.5 4.2 4.2L19.5 6.7" /></svg>
              </div>
              <p class="eyebrow">TRANSAKSI BARU</p>
              <h3 id="receipt-action-title">Transaksi berhasil disimpan</h3>
              <p class="receipt-success-message" id="receipt-success-message">Transaksi masuk ke antrean dan belum dibayar.</p>
              <div class="receipt-action-divider"></div>
              <h4>Cetak struk transaksi ini?</h4>
              <p class="receipt-action-description">Cetak untuk pelanggan, atau pilih Tidak untuk kembali ke dashboard.</p>
              <div class="receipt-action-buttons">
                <button class="primary-button dashboard-action" id="print-receipt-button" type="button">Cetak struk</button>
                <button class="secondary-dashboard-button" id="no-print-receipt-button" type="button">Tidak</button>
              </div>
            </aside>
          </section>
</main>
        <div data-component="footer"></div>
      </div>
    </div>
<script src="../../js/components.js?v=20261216-recent-newest"></script>
    <script src="../../js/app.js?v=20261216-recent-newest"></script>

  </body>
</html>