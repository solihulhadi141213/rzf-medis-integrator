<?php
/**
 * Foto.php
 * Menyajikan foto tenaga medis dengan pemeriksaan sesi dan izin.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('List Medical Personel')) {
    http_response_code(403);
    exit;
}

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit;
}

try {
    $record = medicalPersonelGetRecord((int)$id);
    $path = medicalPersonelPhotoPath($record['photo'] ?? null);
    if (!$record || $path === null || !is_file($path)) {
        http_response_code(404);
        exit;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
    if (!is_string($mime) || !in_array($mime, $allowed, true)) {
        http_response_code(415);
        exit;
    }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($path));
    header('Content-Disposition: inline; filename="' . basename($path) . '"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
} catch (Throwable $exception) {
    error_log('[MedicalPersonel photo display] ' . $exception->getMessage());
    http_response_code(500);
}
