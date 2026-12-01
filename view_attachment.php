<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

require_role($pdo, 'pelapor', 'petugas', 'admin');

$attachmentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$attachmentId || $attachmentId < 1) {
    http_response_code(404);
    exit;
}

$stmt = $pdo->prepare(
    'SELECT a.nama_file, c.user_id
     FROM complaint_attachments a
     INNER JOIN complaints c ON c.id = a.complaint_id
     WHERE a.id = :id
     LIMIT 1'
);
$stmt->execute(['id' => $attachmentId]);
$attachment = $stmt->fetch();

if (!$attachment) {
    http_response_code(404);
    exit;
}

$user = current_user();
if ($user['role'] === 'pelapor' && (int) $attachment['user_id'] !== $user['id']) {
    http_response_code(404);
    exit;
}

$filename = (string) $attachment['nama_file'];
if (!preg_match('/\A[a-f0-9]{32}\.(?:jpg|jpeg|png|webp)\z/i', $filename)) {
    http_response_code(404);
    exit;
}

$filePath = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR
    . 'bukti_pengaduan' . DIRECTORY_SEPARATOR . $filename;
if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit;
}

$fileInfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $fileInfo->file($filePath);
$allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($mimeType, $allowedMimeTypes, true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . (string) filesize($filePath));
header('Content-Disposition: inline; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: private, no-store, max-age=0');
readfile($filePath);
