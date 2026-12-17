<?php
/**
 * Select2Categories.php
 * Sumber data kategori referensi episode perawatan untuk Select2.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
header('Content-Type: application/json; charset=utf-8');
if (!episodeHasAccess('List Episode Of Care Reference')) {
    echo json_encode(['results' => [], 'pagination' => ['more' => false]]);
    exit;
}

// ---------- Parameter dan Data ----------
$keyword = trim((string)($_GET['keyword'] ?? ''));
$page    = max(1, (int)($_GET['page'] ?? 1));

try {
    echo json_encode(episodeSelect2Categories($keyword, $page), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $exception) {
    error_log('[Episode select2 category] ' . $exception->getMessage());
    echo json_encode(['results' => [], 'pagination' => ['more' => false]]);
}
