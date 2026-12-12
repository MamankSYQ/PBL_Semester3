-- Migrasi: pelanggan kini punya nomor telepon DAN email.
-- Jalankan sekali pada database yang sudah berjalan (Neon SQL Editor atau psql).
-- Kolom pelanggan.no_telepon tetap dipakai dan tidak diubah; data lama aman.
-- Database baru cukup memakai washup.sql (sudah memuat kedua kolom).

BEGIN;

ALTER TABLE pelanggan ADD COLUMN IF NOT EXISTS email VARCHAR(255);

ALTER TABLE pelanggan ADD CONSTRAINT chk_pelanggan_email
  CHECK (email IS NULL OR email ~* '^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$');

ALTER TABLE transaksi ADD COLUMN IF NOT EXISTS email_selesai_at TIMESTAMP NULL;

COMMIT;
