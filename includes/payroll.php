<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** Convert PostgreSQL TIME values to minutes after midnight. */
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

/** Fixed WASHUP shift rules: both shifts are eight hours. */
function payroll_shift_rule(?string $shiftName): ?array
{
    $name = strtolower(trim((string)$shiftName));
    if ($name === 'shift pagi') {
        return [
            'name' => 'Shift Pagi',
            'start' => 8 * 60,
            'end' => 16 * 60,
            'start_time' => '08:00',
            'end_time' => '16:00',
        ];
    }
    if ($name === 'shift malam') {
        return [
            'name' => 'Shift Malam',
            'start' => 16 * 60,
            'end' => 24 * 60,
            'start_time' => '16:00',
            'end_time' => '00:00',
        ];
    }

    return null;
}

/** Return Hadir/Terlambat when check-in falls inside its assigned shift. */
function payroll_attendance_category(?string $shiftName, ?string $checkIn): ?string
{
    $rule = payroll_shift_rule($shiftName);
    $checkInMinutes = payroll_time_to_minutes($checkIn);
    if (!$rule || $checkInMinutes === null) {
        return null;
    }

    if ($checkInMinutes < $rule['start'] || $checkInMinutes >= $rule['end']) {
        return null;
    }

    return $checkInMinutes === $rule['start'] ? 'Hadir' : 'Terlambat';
}

/**
 * Overtime incentive:
 * 1.5% x hourly wage x overtime hours.
 * Both WASHUP shifts are eight hours, so hourly wage = daily wage / 8.
 * For Shift Malam, checkout 00:00 means exactly 24:00 (no overtime).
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
    $checkInMinutes = payroll_time_to_minutes($checkIn);
    $checkOutMinutes = payroll_time_to_minutes($checkOut);

    if ($start === null || $end === null || $checkInMinutes === null || $checkOutMinutes === null) {
        return 0;
    }

    if ($start === 8 * 60 && $end === 16 * 60) {
        // Shift Pagi: check-in 08:00-15:59, checkout mulai 16:00 pada tanggal kerja yang sama.
        if ($checkInMinutes < 8 * 60 || $checkInMinutes >= 16 * 60 || $checkOutMinutes < 16 * 60) {
            return 0;
        }
        $overtimeMinutes = $checkOutMinutes - (16 * 60);
    } elseif ($start === 16 * 60 && $end === 0) {
        // Shift Malam: check-in 16:00-23:59, checkout 00:00-15:59 pada hari berikutnya.
        if ($checkInMinutes < 16 * 60 || $checkOutMinutes >= 16 * 60) {
            return 0;
        }
        $overtimeMinutes = $checkOutMinutes;
    } else {
        // Hanya dua shift standar WASHUP yang dihitung.
        return 0;
    }

    if ($overtimeMinutes <= 0) {
        return 0;
    }

    $hourlyWage = $dailyWage / 8;
    return (int)round($hourlyWage * 0.015 * ($overtimeMinutes / 60));
}

/** Admin verification readiness. Regular work requires complete in/out and both verifications. */
function payroll_admin_ready_sql(string $a = 'a'): string
{
    return "({$a}.verifikasi_masuk IS NOT NULL AND ("
        . "{$a}.status_absensi IN ('Izin', 'Sakit') OR ("
        . "{$a}.jam_masuk IS NOT NULL AND {$a}.jam_keluar IS NOT NULL AND {$a}.verifikasi_keluar IS NOT NULL"
        . ")))";
}

/**
 * Attendance can produce payroll only when the employee has a daily wage and the
 * check-in time matches the assigned standard shift. Selesai is accepted only for
 * legacy rows; new rows keep status_absensi as Hadir/Terlambat after checkout.
 */
function payroll_eligible_sql(string $a = 'a', string $k = 'k', string $s = 's'): string
{
    return "({$a}.status_absensi IN ('Hadir', 'Terlambat', 'Selesai')"
        . " AND {$k}.gaji_harian > 0"
        . " AND {$a}.jam_masuk IS NOT NULL"
        . " AND {$s}.status_shift = 'Aktif'"
        . " AND ((LOWER(BTRIM({$s}.nama_shift)) = 'shift pagi'"
        . " AND {$s}.jam_mulai = TIME '08:00' AND {$s}.jam_selesai = TIME '16:00'"
        . " AND {$a}.jam_masuk >= TIME '08:00' AND {$a}.jam_masuk < TIME '16:00')"
        . " OR (LOWER(BTRIM({$s}.nama_shift)) = 'shift malam'"
        . " AND {$s}.jam_mulai = TIME '16:00' AND {$s}.jam_selesai = TIME '00:00'"
        . " AND {$a}.jam_masuk >= TIME '16:00')))";
}

/** Create one daily payroll snapshot after Admin verification and Owner validation. */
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
            s.nama_shift,
            s.status_shift,
            s.jam_mulai AS shift_mulai,
            s.jam_selesai AS shift_selesai
        FROM absensi a
        JOIN karyawan k ON k.id_karyawan = a.id_karyawan
        LEFT JOIN shift s ON s.id_shift = a.id_shift AND s.deleted_at IS NULL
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
    if (!in_array($row['status_absensi'], ['Hadir', 'Terlambat', 'Selesai'], true)) {
        return ['created' => false, 'message' => 'Status absensi tidak memenuhi ketentuan hari kerja bergaji.'];
    }
    if (empty($row['jam_masuk']) || empty($row['jam_keluar']) || empty($row['verifikasi_masuk']) || empty($row['verifikasi_keluar'])) {
        return ['created' => false, 'message' => 'Absensi masuk/keluar harus lengkap dan diverifikasi Admin.'];
    }

    $rule = payroll_shift_rule($row['nama_shift'] ?? null);
    if (!$rule || $row['status_shift'] !== 'Aktif') {
        return ['created' => false, 'message' => 'Shift karyawan tidak valid atau tidak aktif.'];
    }
    $dbStart = payroll_time_to_minutes($row['shift_mulai'] ?? null);
    $dbEnd = payroll_time_to_minutes($row['shift_selesai'] ?? null);
    if ($dbStart !== $rule['start'] || $dbEnd !== ($rule['end'] % 1440)) {
        return ['created' => false, 'message' => 'Jam shift di database tidak sesuai aturan Shift Pagi/Malam.'];
    }

    $category = payroll_attendance_category($row['nama_shift'], $row['jam_masuk']);
    if ($category === null) {
        return ['created' => false, 'message' => 'Jam masuk berada di luar jadwal shift.'];
    }

    // Perbarui status legacy "Selesai" menjadi kategori kehadiran yang benar.
    if ($row['status_absensi'] !== $category) {
        $normalize = $db->prepare('UPDATE absensi SET status_absensi = ? WHERE id_absensi = ?');
        $normalize->execute([$category, $attendanceId]);
    }

    $dailyWage = (int)$row['gaji_harian'];
    if ($dailyWage <= 0) {
        return ['created' => false, 'message' => 'Gaji harian karyawan belum diatur.'];
    }

    // Validasi checkout sesuai tanggal kerja dan shift. Tanggal checkout tidak disimpan
    // sebagai kolom terpisah; endpoint absensi sudah memastikan hari kalender yang benar.
    $checkOutMinutes = payroll_time_to_minutes($row['jam_keluar']);
    if ($checkOutMinutes === null) {
        return ['created' => false, 'message' => 'Jam keluar tidak valid.'];
    }
    if ($rule['name'] === 'Shift Pagi' && $checkOutMinutes < 16 * 60) {
        return ['created' => false, 'message' => 'Shift Pagi hanya dapat selesai mulai pukul 16.00.'];
    }
    if ($rule['name'] === 'Shift Malam' && $checkOutMinutes >= 16 * 60) {
        return ['created' => false, 'message' => 'Shift Malam harus selesai sebelum pukul 16.00 pada hari berikutnya.'];
    }

    $overtime = payroll_calculate_overtime(
        $dailyWage,
        (string)$row['jam_masuk'],
        (string)$row['jam_keluar'],
        (string)$row['shift_mulai'],
        (string)$row['shift_selesai'],
        $category
    );

    // Potongan tetap nol sampai ada kebijakan resmi dari mitra.
    $deduction = 0;
    $total = $dailyWage + $overtime - $deduction;

    $insert = $db->prepare(<<<'SQL'
        INSERT INTO penggajian_harian (
            id_absensi, id_karyawan, tanggal_kerja,
            gaji_pokok, insentif_lembur, potongan, total_gaji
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

    $existing = $db->prepare(<<<'SQL'
        SELECT id_penggajian, total_gaji, status_pembayaran, created_at
        FROM penggajian_harian WHERE id_absensi = ?
        SQL);
    $existing->execute([$attendanceId]);
    $saved = $existing->fetch(PDO::FETCH_ASSOC);
    if (!$saved) {
        throw new RuntimeException('Tanggal kerja karyawan sudah memiliki catatan penggajian dari absensi lain.');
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
            p.id_penggajian, p.id_absensi, p.id_karyawan, p.tanggal_kerja,
            p.gaji_pokok, p.insentif_lembur, p.potongan, p.total_gaji,
            p.status_pembayaran, p.metode_pembayaran, p.waktu_dibayar,
            k.nama_karyawan, k.role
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

    return ['summary' => $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: [], 'items' => $items];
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
        RETURNING id_penggajian, total_gaji, status_pembayaran, metode_pembayaran, waktu_dibayar
        SQL);
    $stmt->execute([$method, $ownerId, $payrollId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        throw new RuntimeException('Catatan tidak ditemukan atau pembayaran sudah pernah dikonfirmasi.');
    }
    return $row;
}

/** List attendance for Owner validation. A payroll row records that Owner approved it. */
function payroll_validation_report(PDO $db, string $from, string $to): array
{
    $ready = payroll_admin_ready_sql('a');
    $eligible = payroll_eligible_sql('a', 'k', 's');

    $stmt = $db->prepare(
        "SELECT
            a.id_absensi, a.tanggal_absensi, a.jam_masuk, a.jam_keluar,
            a.status_absensi, a.keterangan, a.verifikasi_masuk, a.verifikasi_keluar,
            k.nama_karyawan, k.role, k.gaji_harian,
            s.nama_shift, s.jam_mulai AS shift_mulai, s.jam_selesai AS shift_selesai,
            CASE WHEN {$ready} THEN 1 ELSE 0 END AS admin_verified,
            CASE WHEN {$eligible} THEN 1 ELSE 0 END AS eligible_for_payroll,
            CASE WHEN ({$ready} AND {$eligible}) THEN 1 ELSE 0 END AS siap_validasi,
            CASE WHEN p.id_penggajian IS NOT NULL THEN 1 ELSE 0 END AS ada_penggajian,
            p.created_at AS penggajian_dibuat_at,
            CASE
                WHEN a.status_absensi IN ('Izin', 'Sakit') THEN a.status_absensi
                WHEN a.jam_masuk IS NULL THEN 'Belum Absen'
                WHEN LOWER(BTRIM(s.nama_shift)) = 'shift pagi'
                     AND s.jam_mulai = TIME '08:00' AND s.jam_selesai = TIME '16:00'
                     AND a.jam_masuk >= TIME '08:00' AND a.jam_masuk < TIME '16:00'
                    THEN CASE WHEN a.jam_masuk = TIME '08:00' THEN 'Hadir' ELSE 'Terlambat' END
                WHEN LOWER(BTRIM(s.nama_shift)) = 'shift malam'
                     AND s.jam_mulai = TIME '16:00' AND s.jam_selesai = TIME '00:00'
                     AND a.jam_masuk >= TIME '16:00'
                    THEN CASE WHEN a.jam_masuk = TIME '16:00' THEN 'Hadir' ELSE 'Terlambat' END
                ELSE 'Di luar jadwal shift'
            END AS status_kehadiran
        FROM absensi a
        JOIN karyawan k ON k.id_karyawan = a.id_karyawan
        LEFT JOIN shift s ON s.id_shift = a.id_shift AND s.deleted_at IS NULL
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
        foreach (['admin_verified', 'eligible_for_payroll', 'siap_validasi', 'ada_penggajian'] as $field) {
            $item[$field] = (int)$item[$field] === 1;
        }

        $summary['total']++;
        if ($item['ada_penggajian']) {
            $summary['terproses']++;
        } elseif ($item['eligible_for_payroll'] && $item['siap_validasi']) {
            $summary['menunggu_validasi']++;
        } elseif ($item['eligible_for_payroll']) {
            $summary['menunggu_admin']++;
        }

        if (in_array($item['status_absensi'], ['Izin', 'Sakit'], true)) {
            $item['alasan_tidak_digaji'] = $item['status_absensi'] . ' tidak menghasilkan gaji harian';
        } elseif ($item['status_kehadiran'] === 'Di luar jadwal shift') {
            $item['alasan_tidak_digaji'] = 'Jam masuk tidak sesuai jadwal shift';
        } elseif ((int)$item['gaji_harian'] <= 0) {
            $item['alasan_tidak_digaji'] = 'Gaji harian belum diatur';
        } elseif (empty($item['jam_keluar'])) {
            $item['alasan_tidak_digaji'] = 'Menunggu absensi keluar';
        } elseif (!$item['admin_verified']) {
            $item['alasan_tidak_digaji'] = 'Menunggu verifikasi Admin';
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
    $eligible = payroll_eligible_sql('a', 'k', 's');

    $stmt = $db->prepare(
        "SELECT a.id_absensi
         FROM absensi a
         JOIN karyawan k ON k.id_karyawan = a.id_karyawan
         JOIN shift s ON s.id_shift = a.id_shift AND s.deleted_at IS NULL
         WHERE a.deleted_at IS NULL
           AND k.deleted_at IS NULL
           AND k.role IN ('Kasir', 'Petugas')
           AND a.tanggal_absensi BETWEEN ? AND ?
           AND {$ready}
           AND {$eligible}
           AND NOT EXISTS (SELECT 1 FROM penggajian_harian p WHERE p.id_absensi = a.id_absensi)
         ORDER BY a.tanggal_absensi, a.id_absensi"
    );
    $stmt->execute([$from, $to]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Owner validates Admin-verified attendance and creates one immutable payroll snapshot. */
function payroll_validate_attendances(PDO $db, array $ids): array
{
    $ready = payroll_admin_ready_sql('a');
    $eligible = payroll_eligible_sql('a', 'k', 's');
    $select = $db->prepare(
        "SELECT
            a.id_absensi,
            CASE WHEN {$ready} THEN 1 ELSE 0 END AS admin_verified,
            CASE WHEN {$eligible} THEN 1 ELSE 0 END AS eligible_for_payroll,
            p.id_penggajian
         FROM absensi a
         JOIN karyawan k ON k.id_karyawan = a.id_karyawan
         LEFT JOIN shift s ON s.id_shift = a.id_shift AND s.deleted_at IS NULL
         LEFT JOIN penggajian_harian p ON p.id_absensi = a.id_absensi
         WHERE a.id_absensi = ?
           AND a.deleted_at IS NULL
           AND k.deleted_at IS NULL
           AND k.role IN ('Kasir', 'Petugas')
         FOR UPDATE OF a"
    );

    $result = ['validated' => 0, 'already_validated' => 0, 'not_ready' => 0, 'not_eligible' => 0, 'not_found' => 0, 'payroll_created' => 0];
    foreach (array_values(array_unique(array_map('intval', $ids))) as $id) {
        $select->execute([$id]);
        $row = $select->fetch(PDO::FETCH_ASSOC);
        if (!$row) { $result['not_found']++; continue; }
        if ($row['id_penggajian'] !== null) { $result['already_validated']++; continue; }
        if ((int)$row['admin_verified'] !== 1) { $result['not_ready']++; continue; }
        if ((int)$row['eligible_for_payroll'] !== 1) { $result['not_eligible']++; continue; }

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
