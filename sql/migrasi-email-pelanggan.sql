-- Migrasi: pelanggan menggunakan nomor telepon dan email.
-- Aman dijalankan berulang kali.
-- Kolom no_telepon tetap dipertahankan.
-- Kolom email_selesai_at digunakan untuk notifikasi email.

BEGIN;

-- 1. Tambahkan kolom email pelanggan 
ALTER TABLE public.pelanggan
ADD COLUMN IF NOT EXISTS email VARCHAR(255);

-- 2. Tambahkan constraint email 
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conname = 'chk_pelanggan_email'
          AND conrelid = 'public.pelanggan'::regclass
    ) THEN
        ALTER TABLE public.pelanggan
        ADD CONSTRAINT chk_pelanggan_email
        CHECK (
            email IS NULL OR
            email ~* '^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$'
        );
    END IF;
END $$;

-- 3. Tambahkan kolom penanda email selesai 
ALTER TABLE public.transaksi
ADD COLUMN IF NOT EXISTS email_selesai_at TIMESTAMP NULL;

COMMIT;