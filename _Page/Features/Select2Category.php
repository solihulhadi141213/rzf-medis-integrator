<?php
/**
 * Select2Category.php
 * Sumber data Select2 Kategori pada form tambah/edit kode fitur: kategori (urut abjad) yang cocok dengan kata kunci,
 * 10 data per halaman dengan infinite scroll. Selalu dibaca langsung dari database agar daftar terbaru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
$empty = ['results' => [], 'pagination' => ['more' => false]];
if (!featureHasAccess('Create Kode Fitur') && !featureHasAccess('Update Kode Fitur')) {
    featureJson($empty, 403);
}

// ---------- Ambil Input ----------
$search = $_GET['q'] ?? '';
$search = is_string($search) ? mb_substr(trim($search), 0, 255, 'UTF-8') : '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 10;

// ---------- Query Database (10 per halaman; ambil 1 baris lebih untuk mengetahui halaman berikutnya) ----------
try {
    $stmt = $Conn->prepare(
        'SELECT DISTINCT feature_category FROM service_feature '
        . 'WHERE LOWER(feature_category) LIKE :search '
        . 'ORDER BY feature_category ASC LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':search', '%' . mb_strtolower($search, 'UTF-8') . '%', PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit + 1, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $more = count($rows) > $limit;
    $results = [];
    foreach (array_slice($rows, 0, $limit) as $category) {
        $results[] = ['id' => (string) $category, 'text' => (string) $category];
    }
    featureJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Features select2 category] ' . $exception->getMessage());
    featureJson($empty, 500);
}
