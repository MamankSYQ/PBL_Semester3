<?php
// Satu pintu penulisan data dari js/store.js.  (Versi PostgreSQL)
// POST { key: "washupTransactions", ops: [ {op:"create"|"update"|"delete", id, record, changed:[...]} ] }
// Semua penghapusan = soft delete (deleted_at). Aturan bisnis dan hak akses divalidasi di sini, bukan di browser.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/hydrate.php';
require_once __DIR__ . '/../includes/files.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/payroll.php';
$u = api_guard(['Admin', 'Kasir', 'Petugas'], true);
$in = body(); $key = (string)($in['key'] ?? ''); $ops = is_array($in['ops'] ?? null) ? $in['ops'] : [];
$WRITE = ['washupUsers' => ['Admin'], 'washupServices' => ['Admin'], 'washupShifts' => ['Admin'],
  'washupShiftSchedule' => ['Admin'], 'washupShiftSchedulePublished' => ['Admin'], 'washupShiftSchedulePublishedAt' => ['Admin'],
  'washupTransactions' => ['Kasir'], 'washupExpenses' => ['Kasir'], 'washupPetugasAttendance' => ['Petugas', 'Kasir', 'Admin']];
if (!isset($WRITE[$key])) json_out(['error' => 'Kunci data tidak dikenal'], 400);
if (!in_array($u['role'], $WRITE[$key], true)) json_out(['error' => 'Anda tidak punya akses untuk mengubah data ini.'], 403);
if (count($ops) > 200) json_out(['error' => 'Terlalu banyak perubahan sekaligus'], 413);
$scheduleLeafKeys = ['washupShiftSchedule', 'washupShiftSchedulePublished'];
$isScheduleLeaf = in_array($key, $scheduleLeafKeys, true);
$isSchedulePublishedAt = $key === 'washupShiftSchedulePublishedAt';
foreach ($ops as $operation) {
  if (!is_array($operation)) {
    json_out(['error' => 'Format perubahan tidak valid.'], 400);
  }

  // Jadwal dikirim sebagai {date, username, value}; waktu publikasi sebagai {week, value}.
  // Keduanya bukan operasi CRUD {op, id, record} seperti data master.
  if ($isScheduleLeaf) {
    $date = (string)($operation['date'] ?? '');
    $username = trim((string)($operation['username'] ?? ''));
    $value = $operation['value'] ?? null;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4)) || $username === '') {
      json_out(['error' => 'Data jadwal tidak valid.'], 400);
    }
    if ($value !== null && $value !== 'libur' && (!preg_match('/^\d+$/', (string)$value) || (int)$value < 1)) {
      json_out(['error' => 'Pilihan shift tidak valid.'], 400);
    }
    continue;
  }
  if ($isSchedulePublishedAt) {
    $week = (string)($operation['week'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $week) || !checkdate((int)substr($week, 5, 2), (int)substr($week, 8, 2), (int)substr($week, 0, 4))) {
      json_out(['error' => 'Tanggal minggu tidak valid.'], 400);
    }
    continue;
  }

  if (!in_array($operation['op'] ?? '', ['create', 'update', 'delete'], true)) {
    json_out(['error' => 'Jenis operasi tidak valid.'], 400);
  }
  if (($operation['op'] === 'create' || $operation['op'] === 'update') && !is_array($operation['record'] ?? null)) {
    json_out(['error' => 'Data perubahan tidak valid.'], 400);
  }
}

// ---------- helper ----------
// PostgreSQL: ambil ID baru lewat RETURNING (pengganti lastInsertId()).
function ins_id(PDO $db, string $sql, array $params, string $pk): int {
  $st = $db->prepare($sql . ' RETURNING ' . $pk);
  $st->execute($params);
  return (int)$st->fetchColumn();
}
function real_id($v): int {
  if (!preg_match('/^\d+$/', (string)$v)) throw new UserError('Data belum tersimpan di server. Muat ulang halaman lalu coba lagi.');
  return (int)$v;
}
function soft(PDO $db, string $table, string $pk, int $id): void {
  $db->prepare("UPDATE $table SET deleted_at = NOW() WHERE $pk = ? AND deleted_at IS NULL")->execute([$id]);
}
function upd(PDO $db, string $table, string $pk, int $id, array $cols): void {
  if (!$cols) return;   // nama kolom hanya dari peta tetap di bawah, bukan dari input
  $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($cols)));
  $db->prepare("UPDATE $table SET $set WHERE $pk = ? AND deleted_at IS NULL")->execute([...array_values($cols), $id]);
}
function pick(array $op, array $map): array {
  $r = $op['record'] ?? []; $ch = $op['changed'] ?? array_keys($map); $o = [];
  foreach ($map as $field => $col) if (in_array($field, $ch, true) && array_key_exists($field, $r)) $o[$col] = is_string($r[$field]) ? trim($r[$field]) : $r[$field];
  return $o;
}
function need_text(?string $v, string $label): string {
  if ($v === null || trim($v) === '') throw new UserError("$label wajib diisi.");
  return trim($v);
}
function valid_daily_wage($value, bool $requiredForEmployee = false): int {
  if ($value === '' || !is_numeric($value)) throw new UserError('Gaji harian harus berupa angka yang valid.');
  $number = (float)$value;
  if (!is_finite($number) || floor($number) !== $number || $number < 0 || $number > 2147483647) {
    throw new UserError('Gaji harian harus berupa bilangan bulat mulai dari 0.');
  }
  $wage = (int)$number;
  if ($requiredForEmployee && $wage < 1) throw new UserError('Gaji harian Kasir/Petugas wajib diisi dan harus lebih dari 0.');
  return $wage;
}
function valid_email($v, bool $required = true): string {
  $e = strtolower(trim((string)$v));
  if ($e === '') { if ($required) throw new UserError('Email wajib diisi.'); return ''; }
  if (strlen($e) > 255 || !filter_var($e, FILTER_VALIDATE_EMAIL)) throw new UserError('Format email tidak valid.');
  return $e;
}
function valid_phone($v, bool $required = true): string {
  $p = trim((string)$v);
  if ($p === '') { if ($required) throw new UserError('Nomor telepon wajib diisi.'); return ''; }
  if (mb_strlen($p) > 20) throw new UserError('Nomor telepon maksimal 20 karakter.');
  return $p;
}
// Validasi ketat untuk transaksi baru: nama hanya huruf (boleh spasi), telepon hanya angka 10-13 digit.
function valid_customer_name($v): string {
  $n = trim((string)$v);
  if ($n === '') throw new UserError('Nama pelanggan wajib diisi.');
  if (!preg_match('/^\p{L}+(?: \p{L}+)*$/u', $n)) throw new UserError('Nama hanya boleh berisi huruf.');
  return $n;
}
function valid_phone_digits($v): string {
  $p = trim((string)$v);
  if ($p === '') throw new UserError('Nomor telepon wajib diisi.');
  if (!preg_match('/^\d+$/', $p)) throw new UserError('Nomor telepon hanya boleh berisi angka.');
  if (strlen($p) < 10 || strlen($p) > 13) throw new UserError('Nomor telepon harus terdiri dari 10–13 digit.');
  return $p;
}
function hhmm_ok(?string $v, string $label): string {
  if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$v)) throw new UserError("$label tidak valid.");
  return $v;
}
function res(array $op, array $record, array $extra = []): array { return ['id' => $op['id'] ?? null, 'record' => $record] + $extra; }
function find_shift_id(PDO $db, ?string $name): ?int {
  if (!$name) return null;
  $st = $db->prepare('SELECT id_shift FROM shift WHERE nama_shift = ? AND deleted_at IS NULL LIMIT 1'); $st->execute([$name]);
  return ($v = $st->fetchColumn()) === false ? null : (int)$v;
}

/** WASHUP only uses two fixed eight-hour shifts. */
function washup_standard_shift_config(?string $name): ?array {
  $name = strtolower(trim((string)$name));
  if ($name === 'shift pagi') return ['name' => 'Shift Pagi', 'start' => '08:00', 'end' => '16:00', 'start_minute' => 480, 'end_minute' => 960];
  if ($name === 'shift malam') return ['name' => 'Shift Malam', 'start' => '16:00', 'end' => '00:00', 'start_minute' => 960, 'end_minute' => 1440];
  return null;
}

function washup_db_clock(PDO $db): array {
  $row = $db->query("SELECT CURRENT_DATE::text AS tanggal, TO_CHAR(LOCALTIME(0), 'HH24:MI:SS') AS waktu")->fetch(PDO::FETCH_ASSOC);
  if (!$row || empty($row['tanggal']) || empty($row['waktu'])) throw new RuntimeException('Waktu server database tidak dapat dibaca.');
  return $row;
}

function washup_time_minutes(?string $value): ?int {
  return payroll_time_to_minutes($value);
}

/** Get the employee's published shift for a work date, not a shift guessed by the browser. */
function washup_published_shift(PDO $db, int $employeeId, string $workDate): array {
  $st = $db->prepare(<<<'SQL'
    SELECT s.id_shift, s.nama_shift, s.jam_mulai::text AS jam_mulai,
           s.jam_selesai::text AS jam_selesai, s.status_shift
    FROM jadwal_shift_terbit j
    JOIN shift s ON s.id_shift = j.id_shift
    WHERE j.id_karyawan = ?
      AND j.tanggal = ?::date
      AND j.deleted_at IS NULL
      AND j.id_shift IS NOT NULL
      AND s.deleted_at IS NULL
    LIMIT 1
  SQL);
  $st->execute([$employeeId, $workDate]);
  $shift = $st->fetch(PDO::FETCH_ASSOC);
  if (!$shift) throw new UserError('Jadwal shift untuk tanggal ini belum dipublikasikan atau karyawan sedang libur.');

  $rule = washup_standard_shift_config($shift['nama_shift']);
  if (!$rule || $shift['status_shift'] !== 'Aktif') throw new UserError('Shift karyawan tidak valid atau sedang nonaktif.');
  if (washup_time_minutes($shift['jam_mulai']) !== $rule['start_minute'] || washup_time_minutes($shift['jam_selesai']) !== ($rule['end_minute'] % 1440)) {
    throw new UserError('Jam shift di database tidak sesuai. Shift Pagi 08.00-16.00 dan Shift Malam 16.00-24.00.');
  }
  return $shift + ['rule' => $rule];
}

function washup_checkin_category(array $shift, string $serverTime): string {
  $minutes = washup_time_minutes($serverTime);
  $rule = $shift['rule'] ?? washup_standard_shift_config($shift['nama_shift'] ?? null);
  if (!$rule || $minutes === null || $minutes < $rule['start_minute'] || $minutes >= $rule['end_minute']) {
    throw new UserError('Absensi masuk hanya dapat dilakukan sesuai jadwal: Shift Pagi 08.00-16.00 atau Shift Malam 16.00-24.00.');
  }
  return $minutes === $rule['start_minute'] ? 'Hadir' : 'Terlambat';
}

function washup_checkout_is_allowed(array $shift, string $workDate, string $today, string $serverTime): bool {
  $rule = $shift['rule'] ?? washup_standard_shift_config($shift['nama_shift'] ?? null);
  $minutes = washup_time_minutes($serverTime);
  if (!$rule || $minutes === null) return false;

  $work = DateTimeImmutable::createFromFormat('!Y-m-d', $workDate);
  $current = DateTimeImmutable::createFromFormat('!Y-m-d', $today);
  if (!$work || !$current) return false;

  if ($rule['name'] === 'Shift Pagi') {
    return $current->format('Y-m-d') === $work->format('Y-m-d') && $minutes >= 16 * 60;
  }

  return $current->format('Y-m-d') === $work->modify('+1 day')->format('Y-m-d') && $minutes < 16 * 60;
}

// ---------- Akun pengguna (Admin) ----------
function sync_users(PDO $db, array $u, array $ops): array {
  $out = []; $roles = ['Admin', 'Kasir', 'Petugas', 'Owner'];
  $map = ['fullName' => 'nama_karyawan', 'username' => 'username', 'phone' => 'no_telepon', 'role' => 'role', 'dailyWage' => 'gaji_harian', 'status' => 'status_akun'];
  try {
    foreach ($ops as $op) {
      if ($op['op'] === 'create') {
        $r = $op['record'];
        $role = $r['role'] ?? ''; if (!in_array($role, $roles, true)) throw new UserError('Role tidak valid.');
        $username = strtolower(need_text($r['username'] ?? null, 'Username'));
        if (!preg_match('/^[a-z0-9._-]{3,40}$/', $username)) throw new UserError('Username harus 3–40 karakter dan hanya berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
        $status = $r['status'] ?? 'Aktif';
        if (!in_array($status, ['Aktif', 'Nonaktif'], true)) throw new UserError('Status akun tidak valid.');
        $pw = (string)($r['password'] ?? ''); if (strlen($pw) < 8) throw new UserError('Password minimal 8 karakter.');
        $dailyWage = valid_daily_wage($r['dailyWage'] ?? 0, in_array($role, ['Kasir', 'Petugas'], true));
        $newId = ins_id($db,
          'INSERT INTO karyawan (nama_karyawan, username, no_telepon, role, gaji_harian, status_akun, password) VALUES (?,?,?,?,?,?,?)',
          [need_text($r['fullName'] ?? null, 'Nama lengkap'), $username, trim((string)($r['phone'] ?? '')),
           $role, $dailyWage, $status, password_hash($pw, PASSWORD_DEFAULT)],
          'id_karyawan');
        $out[] = res($op, hy_users($db, $newId)[0]);
      } elseif ($op['op'] === 'update') {
        $id = real_id($op['id']); $cols = pick($op, $map);
        if (isset($cols['username'])) {
          $cols['username'] = strtolower(need_text($cols['username'], 'Username'));
          if (!preg_match('/^[a-z0-9._-]{3,40}$/', $cols['username'])) throw new UserError('Username harus 3–40 karakter dan hanya berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
        }
        if (isset($cols['role']) && !in_array($cols['role'], $roles, true)) throw new UserError('Role tidak valid.');
        if (isset($cols['status_akun']) && !in_array($cols['status_akun'], ['Aktif', 'Nonaktif'], true)) throw new UserError('Status akun tidak valid.');
        if (isset($cols['gaji_harian'])) $cols['gaji_harian'] = valid_daily_wage($cols['gaji_harian']);
        $check = $db->prepare('SELECT id_karyawan, is_system_account, role, gaji_harian FROM karyawan WHERE id_karyawan = ? AND deleted_at IS NULL FOR UPDATE');
        $check->execute([$id]);
        $accountRow = $check->fetch();
        if (!$accountRow) throw new UserError('Akun tidak ditemukan.');
        $effectiveRole = $cols['role'] ?? $accountRow['role'];
        $effectiveWage = $cols['gaji_harian'] ?? (int)$accountRow['gaji_harian'];
        if (in_array($effectiveRole, ['Kasir', 'Petugas'], true) && (int)$effectiveWage < 1) {
          throw new UserError('Gaji harian Kasir/Petugas wajib diisi dan harus lebih dari 0.');
        }
        $isSystemAccount = pg_true($accountRow['is_system_account']);
        if ($isSystemAccount) throw new UserError('Akun Admin utama tidak dapat diedit melalui menu Akun Pengguna. Gunakan Edit Profil untuk mengganti password.');
        if ($id === $u['id'] && isset($cols['status_akun']) && $cols['status_akun'] !== 'Aktif') throw new UserError('Anda tidak bisa menonaktifkan akun sendiri.');
        $pw = (string)($op['record']['password'] ?? '');
        if (in_array('password', $op['changed'] ?? [], true) && $pw !== '') {
          if (strlen($pw) < 8) throw new UserError('Password minimal 8 karakter.');
          $cols['password'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        upd($db, 'karyawan', 'id_karyawan', $id, $cols);
        $out[] = res($op, hy_users($db, $id)[0]);
      } elseif ($op['op'] === 'delete') {
        $id = real_id($op['id']);
        $check = $db->prepare('SELECT id_karyawan, is_system_account FROM karyawan WHERE id_karyawan = ? AND deleted_at IS NULL FOR UPDATE');
        $check->execute([$id]);
        $accountRow = $check->fetch();
        if ($id === $u['id'] || ($accountRow && pg_true($accountRow['is_system_account']))) throw new UserError('Akun ini tidak boleh dihapus.');
        soft($db, 'karyawan', 'id_karyawan', $id); $out[] = ['id' => $op['id']];
      }
    }
  } catch (PDOException $e) {
    // PostgreSQL: 23505 = unique_violation (MySQL memakai 23000)
    if ($e->getCode() === '23505') throw new UserError('Username sudah dipakai akun lain.');
    throw $e;
  }
  return $out;
}

// ---------- Layanan & shift (Admin) ----------
function sync_services(PDO $db, array $u, array $ops): array {
  $out = []; $map = ['name' => 'nama_layanan', 'vehicleType' => 'jenis_kendaraan', 'price' => 'harga', 'status' => 'status_layanan'];
  foreach ($ops as $op) {
    if ($op['op'] === 'delete') { soft($db, 'layanan', 'id_layanan', real_id($op['id'])); $out[] = ['id' => $op['id']]; continue; }
    $c = pick($op, $map);
    if (isset($c['nama_layanan'])) $c['nama_layanan'] = need_text($c['nama_layanan'], 'Nama layanan');
    if (isset($c['jenis_kendaraan']) && !in_array($c['jenis_kendaraan'], ['Mobil', 'Motor'], true)) throw new UserError('Jenis kendaraan tidak valid.');
    if (isset($c['harga'])) { $c['harga'] = (int)$c['harga']; if ($c['harga'] < 1) throw new UserError('Harga harus lebih dari 0.'); }
    if (isset($c['status_layanan'])) $c['status_layanan'] = $c['status_layanan'] === 'Nonaktif' ? 'Nonaktif' : 'Aktif';
    if ($op['op'] === 'create') {
      if (count($c) < 4) throw new UserError('Data layanan belum lengkap.');
      $newId = ins_id($db,
        'INSERT INTO layanan (nama_layanan, jenis_kendaraan, harga, status_layanan) VALUES (?,?,?,?)',
        [$c['nama_layanan'], $c['jenis_kendaraan'], $c['harga'], $c['status_layanan']],
        'id_layanan');
      $out[] = res($op, hy_services($db, $newId)[0]);
    } else { $id = real_id($op['id']); upd($db, 'layanan', 'id_layanan', $id, $c); $out[] = res($op, hy_services($db, $id)[0]); }
  }
  return $out;
}
function sync_shifts(PDO $db, array $u, array $ops): array {
  $out = [];
  $map = ['name' => 'nama_shift', 'start' => 'jam_mulai', 'end' => 'jam_selesai', 'status' => 'status_shift'];
  foreach ($ops as $op) {
    if ($op['op'] === 'delete') {
      $id = real_id($op['id']);
      $used = $db->prepare('SELECT 1 FROM jadwal_shift_terbit WHERE id_shift = ? AND deleted_at IS NULL LIMIT 1');
      $used->execute([$id]);
      if ($used->fetchColumn()) throw new UserError('Shift tidak dapat dihapus karena masih digunakan pada jadwal yang sudah dipublikasikan.');
      soft($db, 'shift', 'id_shift', $id);
      $out[] = ['id' => $op['id']];
      continue;
    }

    $c = pick($op, $map);
    $currentRow = null;
    if ($op['op'] === 'update') {
      $current = $db->prepare('SELECT nama_shift, status_shift FROM shift WHERE id_shift = ? AND deleted_at IS NULL');
      $current->execute([real_id($op['id'])]);
      $currentRow = $current->fetch(PDO::FETCH_ASSOC) ?: null;
      if (!$currentRow) throw new UserError('Shift tidak ditemukan.');
      if (!isset($c['nama_shift'])) $c['nama_shift'] = (string)$currentRow['nama_shift'];
    }
    $rule = washup_standard_shift_config($c['nama_shift'] ?? null);
    if (!$rule) throw new UserError('WASHUP hanya menggunakan Shift Pagi dan Shift Malam.');

    // Jadwal shift dibuat tetap sesuai aturan operasional mitra.
    $c['nama_shift'] = $rule['name'];
    $c['jam_mulai'] = $rule['start'];
    $c['jam_selesai'] = $rule['end'];
    if (isset($c['status_shift'])) $c['status_shift'] = $c['status_shift'] === 'Nonaktif' ? 'Nonaktif' : 'Aktif';
    else $c['status_shift'] = $currentRow['status_shift'] ?? 'Aktif';

    if ($op['op'] === 'create') {
      if (count($c) < 4) throw new UserError('Data shift belum lengkap.');
      $newId = ins_id($db,
        'INSERT INTO shift (nama_shift, jam_mulai, jam_selesai, status_shift) VALUES (?,?,?,?)',
        [$c['nama_shift'], $c['jam_mulai'], $c['jam_selesai'], $c['status_shift']],
        'id_shift');
      $out[] = res($op, hy_shifts($db, $newId)[0]);
    } else {
      $id = real_id($op['id']);
      upd($db, 'shift', 'id_shift', $id, $c);
      $out[] = res($op, hy_shifts($db, $id)[0]);
    }
  }
  return $out;
}

// ---------- Transaksi & antrean (Kasir) ----------
function antrean_set_status(PDO $db, int $idAntrean, string $to): void {
  $urut = ['Menunggu', 'Sedang Dicuci', 'Selesai'];
  $st = $db->prepare('SELECT status_antrean FROM antrean WHERE id_antrean = ? AND deleted_at IS NULL FOR UPDATE'); $st->execute([$idAntrean]);
  $from = $st->fetchColumn(); $i = array_search($from, $urut, true); $j = array_search($to, $urut, true);
  if ($i === false || $j === false) throw new UserError('Status pengerjaan tidak valid.');
  if ($j === $i) return;
  if ($j !== $i + 1) throw new UserError("Status tidak bisa diubah dari $from ke $to.");
  // waktu_perubahan_terakhir diisi otomatis oleh trigger trg_antrean_ubah (lihat sql/washup.sql);
  // berlaku untuk semua kendaraan di nomor antrean ini.
  $db->prepare("UPDATE antrean SET status_antrean = ?,
                  waktu_mulai   = CASE WHEN ?::text = 'Sedang Dicuci' THEN LOCALTIME(0) ELSE waktu_mulai END,
                  waktu_selesai = CASE WHEN ?::text = 'Selesai' THEN LOCALTIME(0) ELSE waktu_selesai END
                WHERE id_antrean = ?")->execute([$to, $to, $to, $idAntrean]);
  if ($to === 'Selesai') $GLOBALS['washup_selesai_antrean'][] = $idAntrean;
}

function find_layanan(PDO $db, string $nama, string $jenis): array {
  $st = $db->prepare("SELECT * FROM layanan WHERE nama_layanan = ? AND jenis_kendaraan = ? AND deleted_at IS NULL ORDER BY (status_layanan = 'Aktif') DESC LIMIT 1");
  $st->execute([$nama, $jenis]);
  return $st->fetch() ?: throw new UserError('Layanan tidak ditemukan.');
}
function sync_transactions(PDO $db, array $u, array $ops): array {
  $out = [];
  foreach ($ops as $op) {
    if ($op['op'] === 'create') {
      $r = $op['record'];
      $nama = valid_customer_name($r['customerName'] ?? null); $plat = strtoupper(need_text($r['plateNumber'] ?? null, 'Nomor plat'));
      $jenis = $r['vehicleType'] ?? ''; if (!in_array($jenis, ['Mobil', 'Motor'], true)) throw new UserError('Jenis kendaraan tidak valid.');
      $ly = find_layanan($db, (string)($r['service'] ?? ''), $jenis);
      if ($ly['status_layanan'] !== 'Aktif') throw new UserError('Layanan ini sedang nonaktif.');
      if (!empty($r['shareQueue'])) {   // kendaraan tambahan memakai nomor antrean yang sudah ada (status ikut antrean itu)
        $st = $db->prepare('SELECT id_antrean FROM antrean WHERE tanggal_antrean = CURRENT_DATE AND nomor_antrean = ? AND deleted_at IS NULL FOR UPDATE');
        $st->execute([(int)preg_replace('/\D/', '', $r['shareQueue'])]);
        $idAnt = (int)($st->fetchColumn() ?: throw new UserError('Nomor antrean tidak ditemukan.'));
      } else {
        // PostgreSQL tidak mengizinkan FOR UPDATE bersama MAX(); pakai advisory lock per hari agar nomor tidak kembar.
        $db->query("SELECT pg_advisory_xact_lock(hashtext('antrean_' || CURRENT_DATE::text))");
        $n = 1 + (int)$db->query('SELECT COALESCE(MAX(nomor_antrean), 0) FROM antrean WHERE tanggal_antrean = CURRENT_DATE AND deleted_at IS NULL')->fetchColumn();
        $idAnt = ins_id($db, 'INSERT INTO antrean (nomor_antrean) VALUES (?)', [$n], 'id_antrean');
      }
      $telepon = valid_phone_digits($r['customerPhone'] ?? null); $email = valid_email($r['customerEmail'] ?? null);
      // Member baru = email yang belum pernah tercatat. Pelanggan lama tidak dikirimi ulang.
      $st = $db->prepare('SELECT 1 FROM pelanggan WHERE LOWER(email) = ? LIMIT 1');
      $st->execute([$email]);
      if (!$st->fetchColumn()) $GLOBALS['washup_member_baru'][] = ['email' => $email, 'nama' => $nama];
      $idPel = ins_id($db, 'INSERT INTO pelanggan (nama_pelanggan, no_telepon, email) VALUES (?,?,?)',
                      [$nama, $telepon, $email], 'id_pelanggan');
      $idKen = ins_id($db, 'INSERT INTO kendaraan (id_pelanggan, id_antrean, nomor_plat, jenis_kendaraan) VALUES (?,?,?,?)',
                      [$idPel, $idAnt, $plat, $jenis], 'id_kendaraan');
      // nomor urut transaksi harian (format TRX-YYYYMMDD-NNN), dikunci agar tidak kembar
      $db->query("SELECT pg_advisory_xact_lock(hashtext('trx_' || CURRENT_DATE::text))");
      $urut = 1 + (int)$db->query("SELECT COALESCE(MAX(CAST(SPLIT_PART(no_transaksi, '-', 3) AS INTEGER)), 0) FROM transaksi
                                   WHERE tanggal_transaksi = CURRENT_DATE AND deleted_at IS NULL AND no_transaksi ~ '^TRX-[0-9]{8}-[0-9]+'")->fetchColumn();
      $idTrx = ins_id($db,
        'INSERT INTO transaksi (no_transaksi, id_kendaraan, id_antrean, id_karyawan, tanggal_transaksi, waktu_transaksi, total_harga) VALUES (?,?,?,?,CURRENT_DATE,LOCALTIME(0),?)',
        ['TRX-' . date('Ymd') . '-' . str_pad((string)$urut, 3, '0', STR_PAD_LEFT), $idKen, $idAnt, $u['id'], $ly['harga']],
        'id_transaksi');
      $db->prepare('INSERT INTO detail_transaksi (id_transaksi, id_layanan, jumlah, harga_satuan, subtotal) VALUES (?,?,1,?,?)')
         ->execute([$idTrx, $ly['id_layanan'], $ly['harga'], $ly['harga']]);
      $db->prepare('INSERT INTO antrean_karyawan (id_antrean, id_karyawan) VALUES (?,?) ON CONFLICT DO NOTHING')
         ->execute([$idAnt, $u['id']]);
      $out[] = res($op, hy_transactions($db, $idTrx)[0]);
    } elseif ($op['op'] === 'update') {
      $id = real_id($op['id']); $r = $op['record']; $ch = $op['changed'] ?? [];
      $st = $db->prepare('SELECT t.*, a.status_antrean, k.id_pelanggan, k.jenis_kendaraan FROM transaksi t JOIN antrean a ON a.id_antrean = t.id_antrean
                          JOIN kendaraan k ON k.id_kendaraan = t.id_kendaraan WHERE t.id_transaksi = ? AND t.deleted_at IS NULL FOR UPDATE');
      $st->execute([$id]); $t = $st->fetch() ?: throw new UserError('Transaksi tidak ditemukan.');
      $siblings = [];
      if (in_array('serviceStatus', $ch, true)) { antrean_set_status($db, (int)$t['id_antrean'], (string)$r['serviceStatus']); $siblings = hy_transactions($db, null, (int)$t['id_antrean']); }
      $pc = pick($op, ['customerName' => 'nama_pelanggan', 'customerPhone' => 'no_telepon', 'customerEmail' => 'email']);
      if (isset($pc['no_telepon'])) $pc['no_telepon'] = valid_phone($pc['no_telepon']);
      if (isset($pc['email'])) $pc['email'] = valid_email($pc['email']);
      upd($db, 'pelanggan', 'id_pelanggan', (int)$t['id_pelanggan'], $pc);
      $kc = pick($op, ['plateNumber' => 'nomor_plat', 'vehicleType' => 'jenis_kendaraan']);
      if (isset($kc['nomor_plat'])) $kc['nomor_plat'] = strtoupper(need_text($kc['nomor_plat'], 'Nomor plat'));
      upd($db, 'kendaraan', 'id_kendaraan', (int)$t['id_kendaraan'], $kc);
      if (array_intersect(['service', 'vehicleType'], $ch)) {
        $ly = find_layanan($db, (string)$r['service'], (string)$r['vehicleType']);
        $db->prepare('UPDATE detail_transaksi SET id_layanan = ?, harga_satuan = ?, subtotal = ? WHERE id_transaksi = ? AND deleted_at IS NULL')->execute([$ly['id_layanan'], $ly['harga'], $ly['harga'], $id]);
        upd($db, 'transaksi', 'id_transaksi', $id, ['total_harga' => $ly['harga']]);
      }
      if (array_intersect(['paymentStatus', 'paymentMethod', 'amountReceived', 'change'], $ch)) {
        $ps = ($r['paymentStatus'] ?? '') === 'Lunas' ? 'Lunas' : 'Belum Dibayar';
        $now = $db->prepare('SELECT status_antrean FROM antrean WHERE id_antrean = ?'); $now->execute([$t['id_antrean']]);
        if ($ps === 'Lunas' && $now->fetchColumn() !== 'Selesai') throw new UserError('Pembayaran hanya bisa dikonfirmasi setelah pengerjaan selesai.');
        $metode = $r['paymentMethod'] ?? null; if ($metode !== null && !in_array($metode, ['Tunai', 'QRIS'], true)) throw new UserError('Metode pembayaran tidak valid.');
        $db->prepare("UPDATE transaksi SET status_pembayaran = ?, metode_pembayaran = ?, uang_diterima = ?, kembalian = ?,
                      waktu_pembayaran = CASE WHEN ?::text = 'Lunas' THEN COALESCE(waktu_pembayaran, NOW()) ELSE NULL END WHERE id_transaksi = ?")
           ->execute([$ps, $metode, isset($r['amountReceived']) ? (int)$r['amountReceived'] : null, isset($r['change']) ? (int)$r['change'] : null, $ps, $id]);
      }
      $out[] = res($op, hy_transactions($db, $id)[0], ['siblings' => $siblings]);
    } elseif ($op['op'] === 'delete') {
      $id = real_id($op['id']);
      $st = $db->prepare('SELECT id_antrean FROM transaksi WHERE id_transaksi = ? AND deleted_at IS NULL'); $st->execute([$id]);
      if (($idAnt = $st->fetchColumn()) === false) { $out[] = ['id' => $op['id']]; continue; }
      soft($db, 'transaksi', 'id_transaksi', $id); soft($db, 'detail_transaksi', 'id_transaksi', $id);
      $left = $db->prepare('SELECT COUNT(*) FROM transaksi WHERE id_antrean = ? AND deleted_at IS NULL'); $left->execute([$idAnt]);
      if ((int)$left->fetchColumn() === 0) soft($db, 'antrean', 'id_antrean', (int)$idAnt);   // nomor antrean ditutup bila tak ada kendaraan lagi
      $out[] = ['id' => $op['id']];
    }
  }
  return $out;
}

// ---------- Pengeluaran (Kasir) ----------
function sync_expenses(PDO $db, array $u, array $ops): array {
  $out = [];
  foreach ($ops as $op) {
    if ($op['op'] === 'delete') { soft($db, 'pengeluaran', 'id_pengeluaran', real_id($op['id'])); $out[] = ['id' => $op['id']]; continue; }
    $r = $op['record'];
    $date = (string)($r['date'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) throw new UserError('Tanggal tidak valid.');
    $desc = need_text($r['description'] ?? null, 'Keterangan'); $qty = (int)($r['quantity'] ?? 0);
    if ($qty < 1) throw new UserError('Jumlah barang minimal 1.');
    $unit = (int)($r['unitPrice'] ?? 0) ?: (int)round(((int)($r['amount'] ?? 0)) / $qty);
    if ($unit < 1) throw new UserError('Harga satuan harus lebih dari 0.');
    $proof = (string)($r['proofData'] ?? '');
    if ($op['op'] === 'create') {
      $path = str_starts_with($proof, 'data:') ? save_upload($proof, 'nota', true) : null;
      $newId = ins_id($db,
        'INSERT INTO pengeluaran (id_karyawan, tanggal_pengeluaran, keterangan, jumlah, harga_satuan, nominal_pengeluaran, bukti_nota) VALUES (?,?,?,?,?,?,?)',
        [$u['id'], $date, $desc, $qty, $unit, $qty * $unit, $path], 'id_pengeluaran');
      $out[] = res($op, hy_expenses($db, $newId)[0]);
    } else {
      $id = real_id($op['id']); $c = ['tanggal_pengeluaran' => $date, 'keterangan' => $desc, 'jumlah' => $qty, 'harga_satuan' => $unit, 'nominal_pengeluaran' => $qty * $unit];
      if (str_starts_with($proof, 'data:')) $c['bukti_nota'] = save_upload($proof, 'nota', true);
      upd($db, 'pengeluaran', 'id_pengeluaran', $id, $c); $out[] = res($op, hy_expenses($db, $id)[0]);
    }
  }
  return $out;
}

// ---------- Absensi (Petugas/Kasir: absen sendiri; Admin: verifikasi) ----------
function sync_petugasattendance(PDO $db, array $u, array $ops): array {
  $out = [];
  foreach ($ops as $op) {
    $r = $op['record'] ?? [];
    $ch = $op['changed'] ?? array_keys($r);
    if ($op['op'] === 'delete') throw new UserError('Data absensi tidak bisa dihapus dari aplikasi.');

    // ADMIN: hanya mengelola verifikasi; status kehadiran tetap ditentukan sistem.
    if ($u['role'] === 'Admin') {
      $id = real_id($op['id']);
      $current = $db->prepare('SELECT jam_masuk, jam_keluar FROM absensi WHERE id_absensi = ? AND deleted_at IS NULL FOR UPDATE');
      $current->execute([$id]);
      $attendance = $current->fetch(PDO::FETCH_ASSOC);
      if (!$attendance) throw new UserError('Data absensi tidak ditemukan.');

      $c = [];
      foreach (['In' => 'masuk', 'Out' => 'keluar'] as $key => $column) {
        $field = "check{$key}Verified";
        if (!in_array($field, $ch, true)) continue;
        $requested = !empty($r[$field]);
        if ($requested && empty($attendance["jam_{$column}"])) {
          throw new UserError($key === 'In' ? 'Karyawan belum melakukan absensi masuk.' : 'Karyawan belum melakukan absensi keluar.');
        }
        $c["verifikasi_{$column}"] = $requested ? date('Y-m-d H:i:s') : null;
      }

      if (in_array(null, array_values($c), true)) {
        $payrollCheck = $db->prepare('SELECT 1 FROM penggajian_harian WHERE id_absensi = ? FOR UPDATE');
        $payrollCheck->execute([$id]);
        if ($payrollCheck->fetchColumn()) {
          throw new UserError('Verifikasi tidak dapat dibatalkan karena catatan penggajian sudah dibuat.');
        }
      }

      upd($db, 'absensi', 'id_absensi', $id, $c);
      $out[] = res($op, hy_attendance($db, $id)[0]);
      continue;
    }

    // KASIR/PETUGAS: hanya boleh mengirim absensi untuk akun sendiri.
    $id = 0;
    $existing = null;
    if ($op['op'] === 'update') {
      $id = real_id($op['id']);
      $lookup = $db->prepare(<<<'SQL'
        SELECT id_absensi, id_karyawan, id_shift, tanggal_absensi::text AS tanggal_absensi,
               jam_masuk::text AS jam_masuk, jam_keluar::text AS jam_keluar,
               status_absensi, keterangan
        FROM absensi
        WHERE id_absensi = ? AND deleted_at IS NULL
        FOR UPDATE
        SQL);
      $lookup->execute([$id]);
      $existing = $lookup->fetch(PDO::FETCH_ASSOC) ?: null;
      if (!$existing) throw new UserError('Data absensi tidak ditemukan.');
      if ((int)$existing['id_karyawan'] !== (int)$u['id']) throw new UserError('Anda hanya boleh mengubah absensi sendiri.');
    } else {
      // Absensi baru selalu untuk tanggal server hari ini, bukan tanggal dari browser.
      $clock = washup_db_clock($db);
      $lookup = $db->prepare(<<<'SQL'
        SELECT id_absensi, id_karyawan, id_shift, tanggal_absensi::text AS tanggal_absensi,
               jam_masuk::text AS jam_masuk, jam_keluar::text AS jam_keluar,
               status_absensi, keterangan
        FROM absensi
        WHERE id_karyawan = ? AND tanggal_absensi = ?::date AND deleted_at IS NULL
        FOR UPDATE
        SQL);
      $lookup->execute([$u['id'], $clock['tanggal']]);
      $existing = $lookup->fetch(PDO::FETCH_ASSOC) ?: null;
      if ($existing) throw new UserError('Absensi untuk hari ini sudah tercatat. Muat ulang halaman untuk melanjutkan.');
    }

    // Setelah ada snapshot penggajian, absensi tidak boleh diubah dari akun karyawan.
    if ($existing) {
      $payrollCheck = $db->prepare('SELECT 1 FROM penggajian_harian WHERE id_absensi = ? FOR UPDATE');
      $payrollCheck->execute([(int)$id]);
      if ($payrollCheck->fetchColumn()) {
        throw new UserError('Absensi tidak dapat diubah karena catatan penggajian sudah dibuat. Hubungi Admin.');
      }
    }

    $requestedStatus = in_array('status', $ch, true) ? (string)($r['status'] ?? '') : '';
    $reason = array_key_exists('reason', $r) ? trim((string)$r['reason']) : trim((string)($existing['keterangan'] ?? ''));

    // Izin/Sakit tidak menghasilkan gaji harian dan tidak memuat jam masuk/keluar.
    if (in_array($requestedStatus, ['Izin', 'Sakit'], true)) {
      if ($reason === '') throw new UserError('Keterangan wajib diisi untuk pengajuan Izin/Sakit.');
      if ($existing && (!empty($existing['jam_masuk']) || !empty($existing['jam_keluar']))) {
        throw new UserError('Izin/Sakit tidak dapat dicatat setelah karyawan melakukan absensi masuk.');
      }
      if ($existing) {
        upd($db, 'absensi', 'id_absensi', (int)$id, [
          'id_shift' => null,
          'status_absensi' => $requestedStatus,
          'keterangan' => $reason,
        ]);
      } else {
        $id = ins_id($db,
          'INSERT INTO absensi (id_karyawan, id_shift, tanggal_absensi, status_absensi, keterangan) VALUES (?,NULL,CURRENT_DATE,?,?)',
          [$u['id'], $requestedStatus, $reason],
          'id_absensi');
      }
      $out[] = res($op, hy_attendance($db, (int)$id)[0]);
      continue;
    }

    $wantsCheckIn = in_array('checkIn', $ch, true) && !empty($r['checkIn']);
    $wantsCheckOut = in_array('checkOut', $ch, true) && !empty($r['checkOut']);

    if ($wantsCheckIn) {
      if ($existing && (!empty($existing['jam_masuk']) || in_array($existing['status_absensi'], ['Izin', 'Sakit'], true))) {
        throw new UserError('Absensi masuk sudah tercatat atau hari ini sudah memiliki keterangan izin/sakit.');
      }

      $clock = washup_db_clock($db);
      $shift = washup_published_shift($db, (int)$u['id'], $clock['tanggal']);
      $category = washup_checkin_category($shift, $clock['waktu']);
      $photoData = (string)($r['checkInPhoto'] ?? '');
      if (!str_starts_with($photoData, 'data:image/')) throw new UserError('Bukti foto absensi masuk wajib diunggah.');
      $photoPath = save_upload($photoData, 'absensi');

      $values = [
        'id_shift' => (int)$shift['id_shift'],
        'jam_masuk' => $clock['waktu'],
        'foto_masuk' => $photoPath,
        'status_absensi' => $category,
        'keterangan' => null,
      ];
      if ($existing) {
        upd($db, 'absensi', 'id_absensi', (int)$id, $values);
      } else {
        $id = ins_id($db,
          'INSERT INTO absensi (id_karyawan, id_shift, tanggal_absensi, jam_masuk, foto_masuk, status_absensi, keterangan) VALUES (?,?,?::date,?,?,?,NULL)',
          [$u['id'], (int)$shift['id_shift'], $clock['tanggal'], $clock['waktu'], $photoPath, $category],
          'id_absensi');
      }
    } elseif ($wantsCheckOut) {
      if (!$existing || empty($existing['jam_masuk'])) throw new UserError('Absensi masuk belum tercatat.');
      if (!empty($existing['jam_keluar'])) throw new UserError('Absensi keluar sudah tercatat.');
      if (empty($existing['id_shift'])) throw new UserError('Data shift pada absensi tidak ditemukan.');

      $shiftQuery = $db->prepare('SELECT id_shift, nama_shift, jam_mulai::text AS jam_mulai, jam_selesai::text AS jam_selesai, status_shift FROM shift WHERE id_shift = ? AND deleted_at IS NULL');
      $shiftQuery->execute([(int)$existing['id_shift']]);
      $shift = $shiftQuery->fetch(PDO::FETCH_ASSOC);
      if (!$shift) throw new UserError('Shift yang digunakan pada absensi sudah tidak tersedia.');
      $rule = washup_standard_shift_config($shift['nama_shift']);
      if (!$rule || $shift['status_shift'] !== 'Aktif'
          || washup_time_minutes($shift['jam_mulai']) !== $rule['start_minute']
          || washup_time_minutes($shift['jam_selesai']) !== ($rule['end_minute'] % 1440)) {
        throw new UserError('Konfigurasi shift tidak sesuai aturan WASHUP. Hubungi Admin.');
      }

      $clock = washup_db_clock($db);
      if (!washup_checkout_is_allowed($shift, (string)$existing['tanggal_absensi'], $clock['tanggal'], $clock['waktu'])) {
        $message = $rule['name'] === 'Shift Pagi'
          ? 'Absensi keluar Shift Pagi hanya dapat dilakukan mulai pukul 16.00 pada tanggal kerja yang sama.'
          : 'Absensi keluar Shift Malam hanya dapat dilakukan pukul 00.00-15.59 pada hari berikutnya.';
        throw new UserError($message);
      }

      $category = payroll_attendance_category($shift['nama_shift'], $existing['jam_masuk']);
      if ($category === null) throw new UserError('Jam masuk tidak sesuai dengan jadwal shift. Hubungi Admin untuk koreksi.');
      $photoData = (string)($r['checkOutPhoto'] ?? '');
      if (!str_starts_with($photoData, 'data:image/')) throw new UserError('Bukti foto absensi keluar wajib diunggah.');
      $photoPath = save_upload($photoData, 'absensi');

      // Status database tetap Hadir/Terlambat; label "Selesai" hanya status tampilan setelah jam_keluar terisi.
      upd($db, 'absensi', 'id_absensi', (int)$id, [
        'jam_keluar' => $clock['waktu'],
        'foto_keluar' => $photoPath,
        'status_absensi' => $category,
      ]);
    } else {
      throw new UserError('Perubahan absensi tidak dikenali. Silakan muat ulang halaman.');
    }

    $out[] = res($op, hy_attendance($db, (int)$id)[0]);
  }
  return $out;
}

// ---------- Jadwal shift (Admin) ----------
function upsert_schedule(PDO $db, string $table, array $ops): array {
  foreach ($ops as $op) {
    $date = (string)($op['date'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) throw new UserError('Tanggal jadwal tidak valid.');
    $k = $db->prepare("SELECT id_karyawan FROM karyawan WHERE username = ? AND role IN ('Kasir','Petugas') AND deleted_at IS NULL"); $k->execute([$op['username'] ?? '']);
    if (($kid = $k->fetchColumn()) === false) continue;   // karyawan sudah dihapus: abaikan
    $c = $db->prepare("SELECT id_jadwal FROM $table WHERE id_karyawan = ? AND tanggal = ? AND deleted_at IS NULL"); $c->execute([$kid, $date]); $cur = $c->fetchColumn();
    $dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $isSunday = $dateObject && (int)$dateObject->format('N') === 7;
    // Aturan operasional: hari Minggu selalu libur untuk semua karyawan.
    // Nilai dari browser tidak boleh mengubah Minggu menjadi shift kerja.
    $v = $isSunday ? 'libur' : ($op['value'] ?? null);
    if ($v === null) { if ($cur) soft($db, $table, 'id_jadwal', (int)$cur); continue; }
    $sid = $v === 'libur' ? null : real_id($v);
    if ($sid !== null && !find_shift_by_id($db, $sid)) throw new UserError('Shift tidak ditemukan.');
    if ($cur) $db->prepare("UPDATE $table SET id_shift = ? WHERE id_jadwal = ?")->execute([$sid, $cur]);
    else $db->prepare("INSERT INTO $table (id_karyawan, tanggal, id_shift) VALUES (?,?,?)")->execute([$kid, $date, $sid]);
  }
  return [];
}
function find_shift_by_id(PDO $db, int $id): bool {
  $s = $db->prepare("SELECT nama_shift, jam_mulai::text AS jam_mulai, jam_selesai::text AS jam_selesai, status_shift FROM shift WHERE id_shift = ? AND deleted_at IS NULL");
  $s->execute([$id]);
  $row = $s->fetch(PDO::FETCH_ASSOC);
  if (!$row || $row['status_shift'] !== 'Aktif') return false;
  $rule = washup_standard_shift_config($row['nama_shift']);
  return $rule !== null
    && washup_time_minutes($row['jam_mulai']) === $rule['start_minute']
    && washup_time_minutes($row['jam_selesai']) === ($rule['end_minute'] % 1440);
}
function sync_shiftschedule(PDO $db, array $u, array $ops): array { return upsert_schedule($db, 'jadwal_shift', $ops); }
function sync_shiftschedulepublished(PDO $db, array $u, array $ops): array { return upsert_schedule($db, 'jadwal_shift_terbit', $ops); }
function sync_shiftschedulepublishedat(PDO $db, array $u, array $ops): array {
  foreach ($ops as $op) {
    $week = (string)($op['week'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $week)) throw new UserError('Tanggal minggu tidak valid.');
    if (($op['value'] ?? null) === null) $db->prepare('DELETE FROM jadwal_terbit_minggu WHERE minggu_mulai = ?')->execute([$week]);
    else $db->prepare('INSERT INTO jadwal_terbit_minggu (minggu_mulai, waktu_terbit) VALUES (?, NOW())
                       ON CONFLICT (minggu_mulai) DO UPDATE SET waktu_terbit = NOW()')->execute([$week]);
  }
  return [];
}

// ---------- jalankan ----------
$db = db(); $db->beginTransaction();
try {
  $handler = 'sync_' . strtolower(substr($key, 6));
  $results = $handler($db, $u, $ops);
  $db->commit();
  // Email dikirim setelah commit: hanya untuk data yang benar-benar tersimpan.
  kirim_email_member($GLOBALS['washup_member_baru'] ?? []);
  kirim_notifikasi_selesai($db, $GLOBALS['washup_selesai_antrean'] ?? []);
  json_out(['ok' => true, 'results' => $results]);
} catch (UserError $e) {
  $db->rollBack(); json_out(['error' => $e->getMessage()], 422);
} catch (Throwable $e) {
  if ($db->inTransaction()) $db->rollBack();
  error_log('[washup sync] ' . $e); json_out(['error' => 'Gagal menyimpan ke server. Coba lagi.'], 500);
}