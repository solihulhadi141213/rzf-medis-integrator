<?php
/**
 * Foto.php
 * Menyajikan foto pasien untuk pengguna yang login dan memiliki izin List Patient.
 * File foto disimpan di Storage/Img/Patient (folder yang sama dengan _Proxy/ImageProxy/PatientImage.php).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('List Patient')) {
    http_response_code(403);
    exit;
}

// ---------- Ambil Input ----------
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit;
}

// ---------- Kirim File ----------
try {
    $stmt = $Conn->prepare('SELECT photo FROM patient WHERE patientId = :id LIMIT 1');
    $stmt->execute([':id' => (int)$id]);
    $path = patientPhotoPath($stmt->fetchColumn() ?: null);
    if ($path === null || !is_file($path)) {
        http_response_code(404);
        exit;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
        http_response_code(415);
        exit;
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($path));
    header('Content-Disposition: inline; filename="' . basename($path) . '"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
} catch (Throwable $exception) {
    error_log('[Patient photo display] ' . $exception->getMessage());
    http_response_code(500);
}
