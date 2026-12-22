<?php
/**
 * Select2Asuransi.php
 * Nama asuransi unik (DISTINCT) dari tabel `encounter`, terbaru lebih dulu, 10 data per halaman.
 * Response: { results: [{id, text}], pagination: { more } }
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Create Encounter') && !encounterHasAccess('Update Encounter')) {
    patientJson(['results' => [], 'pagination' => ['more' => false]], 403);
}

// ---------- Ambil Input ----------
$keywordInput = $_GET['keyword'] ?? '';
$keyword = is_string($keywordInput) ? trim($keywordInput) : '';
$page = max(1, (int)filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
$perPage = 10;

// ---------- Proses Database ----------
try {
    $where = "assuranceName IS NOT NULL AND assuranceName <> ''";
    $parameters = [];
    if ($keyword !== '') {
        $where .= ' AND LOWER(assuranceName) LIKE :keyword';
        $parameters[':keyword'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    }

    // Ambil satu baris lebih untuk mengetahui halaman berikutnya
    $stmt = $Conn->prepare(
        'SELECT assuranceName FROM encounter
         WHERE ' . $where . '
         GROUP BY assuranceName
         ORDER BY MAX(encounterId) DESC
         LIMIT :limit OFFSET :offset'
    );
    foreach ($parameters as $name => $value) {
        $stmt->bindValue($name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage + 1, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $results = [];
    foreach (array_slice($rows, 0, $perPage) as $name) {
        $results[] = ['id' => (string)$name, 'text' => (string)$name];
    }
    patientJson(['results' => $results, 'pagination' => ['more' => count($rows) > $perPage]]);
} catch (Throwable $exception) {
    error_log('[Encounter select2 assurance] ' . $exception->getMessage());
    patientJson(['results' => [], 'pagination' => ['more' => false]], 500);
}
