<?php
/**
 * Select2Distinct.php
 * Sumber data Select2 nilai unik (DISTINCT) kolom `language` atau `ethnic`,
 * diurutkan dari yang terbaru, 10 data per halaman dengan infinity scroll.
 * Response: { results: [{id, text}], pagination: { more } }
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Create Patient') && !patientHasAccess('Update Patient')) {
    patientJson(['results' => [], 'pagination' => ['more' => false]], 403);
}

// ---------- Ambil Input (kolom dibatasi daftar eksplisit) ----------
$fields = ['language' => 'language', 'ethnic' => 'ethnic'];
$column = $fields[(string)($_GET['field'] ?? '')] ?? null;
if ($column === null) {
    patientJson(['results' => [], 'pagination' => ['more' => false]], 400);
}
$keywordInput = $_GET['keyword'] ?? '';
$keyword = is_string($keywordInput) ? trim($keywordInput) : '';
$page = max(1, (int)filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
$perPage = 10;

// ---------- Proses Database ----------
try {
    $where = $column . ' IS NOT NULL AND ' . $column . " <> ''";
    if ($keyword !== '') {
        $where .= ' AND LOWER(' . $column . ') LIKE :keyword';
    }
    $stmt = $Conn->prepare(
        'SELECT ' . $column . ' AS value FROM patient
         WHERE ' . $where . '
         GROUP BY ' . $column . '
         ORDER BY MAX(patientId) DESC
         LIMIT :limit OFFSET :offset'
    );
    if ($keyword !== '') {
        $stmt->bindValue(':keyword', '%' . mb_strtolower($keyword, 'UTF-8') . '%', PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage + 1, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $values = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $results = [];
    foreach (array_slice($values, 0, $perPage) as $value) {
        $results[] = ['id' => (string)$value, 'text' => (string)$value];
    }
    patientJson(['results' => $results, 'pagination' => ['more' => count($values) > $perPage]]);
} catch (Throwable $exception) {
    error_log('[Patient select2 distinct] ' . $exception->getMessage());
    patientJson(['results' => [], 'pagination' => ['more' => false]], 500);
}
