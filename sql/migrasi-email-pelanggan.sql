-- Migrasi: kontak pelanggan berubah dari nomor telepon menjadi email.
-- Jalankan sekali pada database yang sudah berjalan:
--   psql "$DATABASE_URL" -f migrasi-email-pelanggan.sql
-- Database baru cukup memakai washup.sql (sudah memuat kolom email).

BEGIN;

ALTER TABLE pelanggan ADD COLUMN IF NOT EXISTS email VARCHAR(255);

ALTER TABLE pelanggan ADD CONSTRAINT chk_pelanggan_email
  CHECK (email IS NULL OR email ~* '^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$');

COMMIT;

-- Kolom lama pelanggan.no_telepon sengaja TIDAK dihapus agar tidak ada data hilang.
-- Setelah yakin tidak dibutuhkan lagi (dan data lama sudah dicadangkan), jalankan:
--   ALTER TABLE pelanggan DROP COLUMN no_telepon;
