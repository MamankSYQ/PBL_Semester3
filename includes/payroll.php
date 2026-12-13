<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** Convert a PostgreSQL TIME value to minutes since midnight. */
function payroll_time_to_minutes(?string $value): ?int
{
    if ($value === null || trim($value) === '') {
        return null;
    }

    if (!preg_match('/^(\d{1,2}):([0-5]\d)(?::[0-5]\d(?:\.\d+)?)?$/', trim($value), $match)) {
        return null;
    }

    $hours = (int)$match[1];
    $minutes = (int)$match[2];

    if ($hours > 23) {
        return null;
    }

    return ($hours * 60) + $minutes;
}

/**
 * Calculate overtime using the rule already displayed by WASHUP:
 * 1.5% x hourly wage x overtime duration (hours).
 * Hourly wage = daily wage / scheduled shift duration (hours).
 */
function payroll_calculate_overtime(
    int $dailyWage,
    ?string $checkIn,
    ?string $checkOut,
    ?string $shiftStart,
    ?string $shiftEnd,
    string $attendanceStatus
): int {
    if (
        $dailyWage <= 0 ||
        !$checkIn ||
        !$checkOut ||
        in_array($attendanceStatus, ['Izin', 'Sakit'], true)
    ) {
        return 0;
    }

    $start = payroll_time_to_minutes($shiftStart);
    $end = payroll_time_to_minutes($shiftEnd);
    $checkout = payroll_time_to_minutes($checkOut);

    if ($start === null || $end === null || $checkout === null) {
        return 0;
    }

    // Shift yang berakhir setelah tengah malam.
    $overnight = $end <= $start;
    $scheduledEnd = $overnight ? $end + 1440 : $end;
    $shiftDuration = $scheduledEnd - $start;

    if ($shiftDuration <= 0) {
        return 0;
    }

    if ($overnight && $checkout < $start) {
        $checkout += 1440;
    }

    $overtimeMinutes = max(0, $checkout - $scheduledEnd);
    if ($overtimeMinutes === 0) {
        return 0;
    }

    $hourlyWage = $dailyWage / ($shiftDuration / 60);
    return (int)round($hourlyWage * 0.015 * ($overtimeMinutes / 60));
}

/**
 * Create one immutable daily payroll snapshot from a completed, verified attendance.
 * Call this inside an existing PDO transaction.
 */
function payroll_generate_from_attendance(PDO $db, int $attendanceId): array
{
    $stmt = $db->prepare(<<<'SQL'
        SELECT
            a.id_absensi,
            a.id_karyawan,
            a.tanggal_absensi,
            a.jam_masuk,
            a.jam_keluar,
            a.status_absensi,
            a.verifikasi_masuk,
            a.verifikasi_keluar,
            k.nama_karyawan,
            k.role,
            k.gaji_harian,
            s.jam_mulai AS shift_mulai,
            s.jam_selesai AS shift_selesai
        FROM absensi a
        JOIN karyawan k
          ON k.id_karyawan = a.id_karyawan
        LEFT JOIN shift s
          ON s.id_shift = a.id_shift
         AND s.deleted_at IS NULL
        WHERE a.id_absensi = ?
          AND a.deleted_at IS NULL
          AND k.deleted_at IS NULL
        FOR UPDATE OF a, k
        SQL);
    $stmt->execute([$attendanceId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return ['created' => false, 'message' => 'Data absensi tidak ditemukan.'];
    }

    if (!in_array($row['role'], ['Kasir', 'Petugas'], true)) {
        return ['created' => false, 'message' => 'Role ini tidak termasuk penerima gaji harian.'];
    }

    // Samakan kelayakan hari kerja dengan laporan karyawan yang sudah ada.
    if (!in_array($row['status_absensi'], ['Hadir', 'Terlambat'], true) || empty($row['jam_masuk'])) {
        return ['created' => false, 'message' => 'Absensi tidak memenuhi ketentuan hari kerja bergaji.'];
    }

    // Catatan gaji baru dibuat setelah satu shift selesai dan kedua absensi diverifikasi.
    if (
        empty($row['jam_keluar']) ||
        empty($row['verifikasi_masuk']) ||
        empty($row['verifikasi_keluar'])
    ) {
        return ['created' => false, 'message' => 'Menunggu absensi keluar dan verifikasi Admin.'];
    }

    $dailyWage = (int)$row['gaji_harian'];
    if ($dailyWage <= 0) {
        return ['created' => false, 'message' => 'Gaji harian karyawan belum diatur.'];
    }

    $overtime = payroll_calculate_overtime(
        $dailyWage,
        $row['jam_masuk'],
        $row['jam_keluar'],
        $row['shift_mulai'] ?? null,
        $row['shift_selesai'] ?? null,
        (string)$row['status_absensi']
    );

    // Belum ada aturan potongan yang dikonfirmasi mitra; jangan mengarang potongan.
    $deduction = 0;
    $total = $dailyWage + $overtime - $deduction;

    $insert = $db->prepare(<<<'SQL'
        INSERT INTO penggajian_harian (
            id_absensi,
            id_karyawan,
            tanggal_kerja,
            gaji_pokok,
            insentif_lembur,
            potongan,
            total_gaji
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON CONFLICT DO NOTHING
        RETURNING id_penggajian, total_gaji, status_pembayaran
        SQL);
    $insert->execute([
        $attendanceId,
        (int)$row['id_karyawan'],
        $row['tanggal_absensi'],
        $dailyWage,
        $overtime,
        $deduction,
        $total,
    ]);

    $saved = $insert->fetch(PDO::FETCH_ASSOC);
    if ($saved) {
        return [
            'created' => true,
            'id_penggajian' => (int)$saved['id_penggajian'],
            'total_gaji' => (int)$saved['total_gaji'],
            'status_pembayaran' => $saved['status_pembayaran'],
        ];
    }

    // Idempotent: if attendance has already been processed, return the existing row.
    $existing = $db->prepare(<<<'SQL'
        SELECT id_penggajian, total_gaji, status_pembayaran
        FROM penggajian_harian
        WHERE id_absensi = ?
        SQL);
    $existing->execute([$attendanceId]);
    $saved = $existing->fetch(PDO::FETCH_ASSOC);

    if (!$saved) {
        throw new RuntimeException(
            'Tanggal kerja karyawan sudah memiliki catatan penggajian dari absensi lain.'
        );
    }

    return [
        'created' => false,
        'id_penggajian' => (int)$saved['id_penggajian'],
        'total_gaji' => (int)$saved['total_gaji'],
        'status_pembayaran' => $saved['status_pembayaran'],
        'message' => 'Penggajian untuk absensi ini sudah pernah dicatat.',
    ];
}

/** Backfill eligible attendance rows in a selected period. Existing payroll is never duplicated. */
function payroll_generate_period(PDO $db, string $from, string $to): array
{
    $stmt = $db->prepare(<<<'SQL'
        SELECT a.id_absensi
        FROM absensi a
        JOIN karyawan k ON k.id_karyawan = a.id_karyawan
        WHERE a.deleted_at IS NULL
          AND k.deleted_at IS NULL
          AND k.role IN ('Kasir', 'Petugas')
          AND k.gaji_harian > 0
          AND a.tanggal_absensi BETWEEN ? AND ?
          AND a.status_absensi IN ('Hadir', 'Terlambat')
          AND a.jam_masuk IS NOT NULL
          AND a.jam_keluar IS NOT NULL
          AND a.verifikasi_masuk IS NOT NULL
          AND a.verifikasi_keluar IS NOT NULL
        ORDER BY a.tanggal_absensi, a.id_absensi
        SQL);
    $stmt->execute([$from, $to]);

    $created = 0;
    $alreadyExists = 0;
    $skipped = 0;

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $result = payroll_generate_from_attendance($db, (int)$id);
        if (!empty($result['created'])) {
            $created++;
        } elseif (!empty($result['id_penggajian'])) {
            $alreadyExists++;
        } else {
            $skipped++;
        }
    }

    return [
        'created' => $created,
        'already_exists' => $alreadyExists,
        'skipped' => $skipped,
    ];
}

/** Return daily payroll rows and period totals for the Owner report. */
function payroll_get_report(PDO $db, string $from, string $to): array
{
    $stmt = $db->prepare(<<<'SQL'
        SELECT
            p.id_penggajian,
            p.id_absensi,
            p.id_karyawan,
            p.tanggal_kerja,
            p.gaji_pokok,
            p.insentif_lembur,
            p.potongan,
            p.total_gaji,
            p.status_pembayaran,
            p.metode_pembayaran,
            p.waktu_dibayar,
            k.nama_karyawan,
            k.role
        FROM penggajian_harian p
        JOIN karyawan k ON k.id_karyawan = p.id_karyawan
        WHERE p.tanggal_kerja BETWEEN ? AND ?
        ORDER BY p.tanggal_kerja DESC, k.nama_karyawan ASC
        SQL);
    $stmt->execute([$from, $to]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $summaryStmt = $db->prepare(<<<'SQL'
        SELECT
            COUNT(*) FILTER (WHERE status_pembayaran <> 'Dibatalkan') AS jumlah_penggajian,
            COALESCE(SUM(total_gaji) FILTER (WHERE status_pembayaran <> 'Dibatalkan'), 0) AS total_gaji,
            COALESCE(SUM(total_gaji) FILTER (WHERE status_pembayaran = 'Dibayar'), 0) AS total_dibayar,
            COALESCE(SUM(total_gaji) FILTER (WHERE status_pembayaran = 'Menunggu Pembayaran'), 0) AS total_belum_dibayar,
            COALESCE(SUM(insentif_lembur) FILTER (WHERE status_pembayaran <> 'Dibatalkan'), 0) AS total_insentif
        FROM penggajian_harian
        WHERE tanggal_kerja BETWEEN ? AND ?
        SQL);
    $summaryStmt->execute([$from, $to]);

    return [
        'summary' => $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: [],
        'items' => $items,
    ];
}

/** Mark a payroll row as paid after the real payment has been made outside WASHUP. */
function payroll_mark_paid(PDO $db, int $payrollId, int $ownerId, string $method): array
{
    if (!in_array($method, ['Tunai', 'Transfer', 'Lainnya'], true)) {
        throw new InvalidArgumentException('Metode pembayaran tidak valid.');
    }

    $stmt = $db->prepare(<<<'SQL'
        UPDATE penggajian_harian
        SET status_pembayaran = 'Dibayar',
            metode_pembayaran = ?,
            waktu_dibayar = CURRENT_TIMESTAMP,
            dibayar_oleh = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE id_penggajian = ?
          AND status_pembayaran = 'Menunggu Pembayaran'
        RETURNING id_penggajian, total_gaji, status_pembayaran,
                  metode_pembayaran, waktu_dibayar
        SQL);
    $stmt->execute([$method, $ownerId, $payrollId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        throw new RuntimeException('Catatan tidak ditemukan atau pembayaran sudah pernah dikonfirmasi.');
    }

    return $row;
}
