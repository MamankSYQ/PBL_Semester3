<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/payroll.php';

function payroll_api_valid_date($value): bool
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }

    return checkdate(
        (int)substr($value, 5, 2),
        (int)substr($value, 8, 2),
        (int)substr($value, 0, 4)
    );
}

function payroll_api_period_is_reasonable(string $from, string $to): bool
{
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
    $end = DateTimeImmutable::createFromFormat('!Y-m-d', $to);
    if (!$start || !$end || $from > $to) {
        return false;
    }

    return (int)$start->diff($end)->days <= 31;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $u = api_guard(['Owner']);
    $from = $_GET['from'] ?? date('Y-m-01');
    $to = $_GET['to'] ?? date('Y-m-d');

    if (
        !payroll_api_valid_date($from) ||
        !payroll_api_valid_date($to) ||
        !payroll_api_period_is_reasonable($from, $to)
    ) {
        json_out(['error' => 'Periode laporan tidak valid.'], 400);
    }

    try {
        $report = payroll_get_report(db(), $from, $to);
        json_out([
            'ok' => true,
            'summary' => $report['summary'],
            'items' => $report['items'],
        ]);
    } catch (Throwable $e) {
        error_log('[WASHUP payroll report] ' . $e);
        json_out(['error' => 'Gagal mengambil laporan penggajian.'], 500);
    }
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    json_out(['error' => 'Metode request tidak didukung.'], 405);
}

$u = api_guard(['Owner'], true);
$input = body();
$action = (string)($input['action'] ?? '');
$db = db();

try {
    $db->beginTransaction();

    if ($action === 'generate_period') {
        $from = $input['from'] ?? null;
        $to = $input['to'] ?? null;

        if (
            !payroll_api_valid_date($from) ||
            !payroll_api_valid_date($to) ||
            !payroll_api_period_is_reasonable($from, $to)
        ) {
            throw new InvalidArgumentException('Periode proses penggajian tidak valid. Maksimal 32 tanggal kalender.');
        }

        $result = payroll_generate_period($db, $from, $to);
        $db->commit();

        json_out([
            'ok' => true,
            'result' => $result,
            'message' => 'Pemeriksaan absensi terverifikasi selesai.',
        ]);
    }

    if ($action === 'mark_paid') {
        $payrollId = filter_var($input['id_penggajian'] ?? null, FILTER_VALIDATE_INT);
        if (!$payrollId || $payrollId < 1) {
            throw new InvalidArgumentException('ID penggajian tidak valid.');
        }

        $paymentMethod = (string)($input['metode_pembayaran'] ?? '');
        $result = payroll_mark_paid($db, $payrollId, (int)$u['id'], $paymentMethod);
        $db->commit();

        json_out([
            'ok' => true,
            'data' => $result,
            'message' => 'Konfirmasi pembayaran berhasil dicatat.',
        ]);
    }

    throw new InvalidArgumentException('Aksi penggajian tidak dikenal.');

} catch (InvalidArgumentException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    json_out(['error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('[WASHUP payroll API] ' . $e);
    json_out(['error' => 'Proses penggajian gagal. Periksa log server.'], 500);
}
