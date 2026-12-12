<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';

use PHPMailer\PHPMailer\PHPMailer;

function buat_mailer(array $c): PHPMailer {
  $m = new PHPMailer(true);
  $m->isSMTP();
  $m->Host = $c['SMTP_HOST']; $m->Port = (int)$c['SMTP_PORT'];
  $m->SMTPAuth = true; $m->Username = $c['SMTP_USER']; $m->Password = $c['SMTP_PASS'];
  $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $m->Timeout = 10;   // jangan biarkan proses simpan menggantung kalau server email bermasalah
  $m->CharSet = 'UTF-8';
  $m->setFrom($c['MAIL_FROM_EMAIL'], $c['MAIL_FROM_NAME']);
  return $m;
}

// Dipanggil setelah transaksi baru tersimpan, khusus pelanggan yang emailnya belum pernah tercatat.
function kirim_email_member(array $memberList): void {
  $c = cfg();
  if (empty($c['SMTP_HOST']) || !$memberList) return;   // SMTP belum diisi: lewati
  foreach ($memberList as $r) {
    try {
      $m = buat_mailer($c);
      $m->addAddress($r['email'], $r['nama']);
      $m->Subject = 'Anda telah menjadi member';
      $m->Body = "Halo {$r['nama']},\n\nSelamat, Anda telah menjadi member {$c['MAIL_FROM_NAME']}.\n\n"
               . "Terima kasih sudah mempercayakan kendaraan Anda kepada kami.\n{$c['MAIL_FROM_NAME']}";
      $m->send();
    } catch (Throwable $e) {
      error_log('[washup mail] ' . $e->getMessage());   // gagal kirim tidak boleh merusak proses simpan
    }
  }
}

function kirim_notifikasi_selesai(PDO $db, array $idAntreanList): void {
  $c = cfg();
  if (empty($c['SMTP_HOST']) || !$idAntreanList) return;   // SMTP belum diisi: lewati
  foreach (array_unique($idAntreanList) as $idAntrean) {
    $st = $db->prepare("SELECT t.id_transaksi, t.no_transaksi, a.nomor_antrean, k.nomor_plat,
                               p.nama_pelanggan, p.email
                        FROM transaksi t
                        JOIN antrean a ON a.id_antrean = t.id_antrean
                        JOIN kendaraan k ON k.id_kendaraan = t.id_kendaraan
                        JOIN pelanggan p ON p.id_pelanggan = k.id_pelanggan
                        WHERE t.id_antrean = ? AND t.deleted_at IS NULL
                          AND t.email_selesai_at IS NULL AND COALESCE(p.email, '') <> ''");
    $st->execute([$idAntrean]);
    foreach ($st->fetchAll() as $r) {
      try {
        $m = buat_mailer($c);
        $m->addAddress($r['email'], $r['nama_pelanggan']);
        $m->Subject = 'Cuci kendaraan Anda sudah selesai';
        $m->Body = "Halo {$r['nama_pelanggan']},\n\nKendaraan dengan plat {$r['nomor_plat']} "
                 . "(antrean A" . str_pad((string)$r['nomor_antrean'], 2, '0', STR_PAD_LEFT)
                 . ") sudah selesai dicuci dan siap diambil.\n\nTerima kasih.\n{$c['MAIL_FROM_NAME']}";
        $m->send();
        $db->prepare('UPDATE transaksi SET email_selesai_at = NOW() WHERE id_transaksi = ?')
           ->execute([$r['id_transaksi']]);
      } catch (Throwable $e) {
        error_log('[washup mail] ' . $e->getMessage());   // gagal kirim tidak boleh merusak proses simpan
      }
    }
  }
}