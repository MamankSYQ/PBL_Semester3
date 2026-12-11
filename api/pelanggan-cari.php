<?php
// GET api/pelanggan-cari.php?telepon=0881...
//   Mencari pelanggan lama berdasarkan awalan nomor telepon (min. 4 digit) untuk fitur isi-otomatis di Transaksi Baru.
//   Hasil: satu baris per kombinasi (nama, email, plat) yang unik, terbaru lebih dulu, maksimal 8.
//   Format nomor disamakan: +62812.. / 62812.. dianggap sama dengan 0812..
require __DIR__ . '/../includes/auth.php';
api_guard(['Kasir']);

$digits = preg_replace('/\D+/', '', (string)($_GET['telepon'] ?? ''));
if (strncmp($digits, '62', 2) === 0) $digits = '0' . substr($digits, 2);
if (strlen($digits) < 4 || strlen($digits) > 20) json_out(['results' => []]);

try {
  // DISTINCT ON membuang duplikat (setiap transaksi lama membuat baris pelanggan baru).
  // Hanya kendaraan yang punya transaksi aktif (belum dihapus) yang ikut disarankan.
  $st = db()->prepare("SELECT * FROM (
      SELECT DISTINCT ON (lower(btrim(p.nama_pelanggan)), lower(COALESCE(p.email, '')), upper(k.nomor_plat))
             p.nama_pelanggan, p.no_telepon, p.email, k.nomor_plat, k.jenis_kendaraan, k.id_kendaraan
      FROM pelanggan p
      JOIN kendaraan k ON k.id_pelanggan = p.id_pelanggan AND k.deleted_at IS NULL
      WHERE p.deleted_at IS NULL
        AND regexp_replace(regexp_replace(COALESCE(p.no_telepon, ''), '\\D', '', 'g'), '^62', '0') LIKE ?
        AND EXISTS (SELECT 1 FROM transaksi t WHERE t.id_kendaraan = k.id_kendaraan AND t.deleted_at IS NULL)
      ORDER BY lower(btrim(p.nama_pelanggan)), lower(COALESCE(p.email, '')), upper(k.nomor_plat), k.id_kendaraan DESC
    ) s ORDER BY s.id_kendaraan DESC LIMIT 8");
  $st->execute([$digits . '%']);
  $out = array_map(fn($r) => [
    'nama'    => $r['nama_pelanggan'],
    'telepon' => (string)($r['no_telepon'] ?? ''),
    'email'   => (string)($r['email'] ?? ''),
    'plat'    => $r['nomor_plat'],
    'jenis'   => $r['jenis_kendaraan'],
  ], $st->fetchAll());
  json_out(['results' => $out]);
} catch (Throwable $e) {
  error_log('[washup pelanggan-cari] ' . $e);
  json_out(['results' => []]);
}
