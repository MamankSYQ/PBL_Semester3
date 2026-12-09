<?php
// Menyajikan file upload dari folder uploads/ HANYA saat STORAGE_DRIVER = local (pengembangan lokal).
// Wajib login; key divalidasi ketat sehingga tidak bisa membaca file lain di server.
require __DIR__ . '/../includes/files.php';
api_guard(['Admin', 'Kasir', 'Petugas', 'Owner']);

$path = storage_driver() === 'local' ? storage_local_path((string)($_GET['key'] ?? '')) : null;
if ($path === null || !is_file($path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('File tidak ditemukan.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=300');
readfile($path);
