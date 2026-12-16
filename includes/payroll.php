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
 * Calculate overtime using the rule already used by WASHUP:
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

    // Handle shifts that end after midnight.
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
 * Admin verification readiness. Izin/Sakit only require the Admin's check-in verification;
 * regular workdays require complete in/out times and both Admin verifications.
 */
function payroll_admin_ready_sql(string $a = 'a'): string
{
    return "({$a}.verifikasi_masuk IS NOT NULL AND ("
        . "{$a}.status_absensi IN ('Izin', 'Sakit') OR ("
        . "{$a}.jam_masuk IS NOT NULL AND {$a}.jam_keluar IS NOT NULL AND {$a}.verifikasi_keluar IS NOT NULL"
        . ")))";
}

/** Only a verified Hadir/Terlambat record with a configured daily wage can produce payroll. */
function payroll_eligible_sql(string $a = 'a', string $k = 'k'): string
{
    return "({$a}.status_absensi IN ('Hadir', 'Terlambat') AND {$k}.gaji_harian > 0)";
}

/**
 * Create one daily payroll snapshot.
 * This function is called by the Owner-only validation endpoint, inside its PDO transaction.
 * The existence of the payroll row is the persistent marker that this eligible attendance
 * has passed Owner validation. No additional absensi columns or migration are required.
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

    if (!in_array($row['status_absensi'], ['Hadir', 'Terlambat'], true) || empty($row['jam_masuk'])) {
        return ['created' => false, 'message' => 'Absensi tidak memenuhi ketentuan hari kerja bergaji.'];
    }

    if (
        empty($row['jam_keluar']) ||
        empty($row['verifikasi_masuk']) ||
        empty($row['verifikasi_keluar'])
    ) {
        return ['created' => false, 'message' => 'Absensi belum lengkap diverifikasi Admin.'];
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

    // Potongan tetap nol sampai mitra menetapkan kebijakan potongan.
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
        RETURNING id_penggajian, total_gaji, status_pembayaran, created_at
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
            'created_at' => $saved['created_at'],
        ];
    }

    // Idempotent: return an existing record instead of inserting it twice.
    $existing = $db->prepare(<<<'SQL'
        SELECT id_penggajian, total_gaji, status_pembayaran, created_at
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
        'created_at' => $saved['created_at'],
        'message' => 'Penggajian untuk absensi ini sudah pernah dicatat.',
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

/**
 * List employee attendance for the selected period.
 * An existing payroll row is used as the persistent marker of completed Owner validation.
 * No new columns or tables are needed for this workflow.
 */
function payroll_validation_report(PDO $db, string $from, string $to): array
{
    $ready = payroll_admin_ready_sql('a');
    $eligible = payroll_eligible_sql('a', 'k');

    $stmt = $db->prepare(
        "SELECT
            a.id_absensi,
            a.tanggal_absensi,
            a.jam_masuk,
            a.jam_keluar,
            a.status_absensi,
            a.keterangan,
            a.verifikasi_masuk,
            a.verifikasi_keluar,
            k.nama_karyawan,
            k.role,
            k.gaji_harian,
            s.nama_shift,
            CASE WHEN {$ready} THEN 1 ELSE 0 END AS admin_verified,
            CASE WHEN {$eligible} THEN 1 ELSE 0 END AS eligible_for_payroll,
            CASE WHEN ({$ready} AND {$eligible}) THEN 1 ELSE 0 END AS siap_validasi,
            CASE WHEN p.id_penggajian IS NOT NULL THEN 1 ELSE 0 END AS ada_penggajian,
            p.created_at AS penggajian_dibuat_at
        FROM absensi a
        JOIN karyawan k ON k.id_karyawan = a.id_karyawan
        LEFT JOIN shift s ON s.id_shift = a.id_shift
        LEFT JOIN penggajian_harian p ON p.id_absensi = a.id_absensi
        WHERE a.deleted_at IS NULL
          AND k.deleted_at IS NULL
          AND k.role IN ('Kasir', 'Petugas')
          AND a.tanggal_absensi BETWEEN ? AND ?
        ORDER BY a.tanggal_absensi DESC, k.nama_karyawan ASC, a.id_absensi ASC"
    );
    $stmt->execute([$from, $to]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $summary = ['total' => 0, 'menunggu_admin' => 0, 'menunggu_validasi' => 0, 'terproses' => 0];
    foreach ($items as &$item) {
        $item['admin_verified'] = (int)$item['admin_verified'] === 1;
        $item['eligible_for_payroll'] = (int)$item['eligible_for_payroll'] === 1;
        $item['siap_validasi'] = (int)$item['siap_validasi'] === 1;
        $item['ada_penggajian'] = (int)$item['ada_penggajian'] === 1;

        $summary['total']++;
        if ($item['ada_penggajian']) {
            $summary['terproses']++;
        } elseif ($item['eligible_for_payroll'] && $item['siap_validasi']) {
            $summary['menunggu_validasi']++;
        } elseif ($item['eligible_for_payroll']) {
            $summary['menunggu_admin']++;
        }

        if (!$item['eligible_for_payroll']) {
            $item['alasan_tidak_digaji'] = (int)$item['gaji_harian'] <= 0
                && in_array($item['status_absensi'], ['Hadir', 'Terlambat'], true)
                ? 'Gaji harian belum diatur'
                : 'Tidak menghasilkan gaji harian';
        } else {
            $item['alasan_tidak_digaji'] = null;
        }
    }
    unset($item);

    return ['summary' => $summary, 'items' => $items];
}

/** Eligible attendance IDs that have completed Admin verification and no payroll row yet. */
function payroll_pending_validation_ids(PDO $db, string $from, string $to): array
{
    $ready = payroll_admin_ready_sql('a');
    $eligible = payroll_eligible_sql('a', 'k');

    $stmt = $db->prepare(
        "SELECT a.id_absensi
         FROM absensi a
         JOIN karyawan k ON k.id_karyawan = a.id_karyawan
         WHERE a.deleted_at IS NULL
           AND k.deleted_at IS NULL
           AND k.role IN ('Kasir', 'Petugas')
           AND a.tanggal_absensi BETWEEN ? AND ?
           AND {$ready}
           AND {$eligible}
           AND NOT EXISTS (
               SELECT 1 FROM penggajian_harian p WHERE p.id_absensi = a.id_absensi
           )
         ORDER BY a.tanggal_absensi, a.id_absensi"
    );
    $stmt->execute([$from, $to]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Owner validates Admin-verified, payroll-eligible attendance.
 * The payroll row itself records that this attendance has passed the Owner validation step.
 * Call only from the Owner-protected API and inside a PDO transaction.
 */
function payroll_validate_attendances(PDO $db, array $ids): array
{
    $ready = payroll_admin_ready_sql('a');
    $eligible = payroll_eligible_sql('a', 'k');
    $select = $db->prepare(
        "SELECT
            a.id_absensi,
            CASE WHEN {$ready} THEN 1 ELSE 0 END AS admin_verified,
            CASE WHEN {$eligible} THEN 1 ELSE 0 END AS eligible_for_payroll,
            p.id_penggajian
         FROM absensi a
         JOIN karyawan k ON k.id_karyawan = a.id_karyawan
         LEFT JOIN penggajian_harian p ON p.id_absensi = a.id_absensi
         WHERE a.id_absensi = ?
           AND a.deleted_at IS NULL
           AND k.deleted_at IS NULL
           AND k.role IN ('Kasir', 'Petugas')
         FOR UPDATE OF a"
    );

    $result = [
        'validated' => 0,
        'already_validated' => 0,
        'not_ready' => 0,
        'not_eligible' => 0,
        'not_found' => 0,
        'payroll_created' => 0,
    ];

    foreach (array_values(array_unique(array_map('intval', $ids))) as $id) {
        $select->execute([$id]);
        $row = $select->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $result['not_found']++;
            continue;
        }
        if ($row['id_penggajian'] !== null) {
            $result['already_validated']++;
            continue;
        }
        if ((int)$row['admin_verified'] !== 1) {
            $result['not_ready']++;
            continue;
        }
        if ((int)$row['eligible_for_payroll'] !== 1) {
            $result['not_eligible']++;
            continue;
        }

        $payroll = payroll_generate_from_attendance($db, $id);
        if (!empty($payroll['created'])) {
            $result['validated']++;
            $result['payroll_created']++;
        } elseif (!empty($payroll['id_penggajian'])) {
            $result['already_validated']++;
        } else {
            $result['not_eligible']++;
        }
    }

    return $result;
}
