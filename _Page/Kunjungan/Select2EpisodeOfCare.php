<?php
/**
 * Select2EpisodeOfCare.php
 * Pencarian Episode Of Care milik pasien terpilih untuk field "Episode Of Care" pada form kunjungan, 10 data per halaman.
 * EOC berstatus cancelled/entered-in-error tidak ditampilkan, kecuali EOC yang sedang terpilih (parameter selected).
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
$patientId = (int)filter_var($_GET['patientId'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$selectedId = (int)filter_var($_GET['selected'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
if ($patientId < 1) {
    patientJson(['results' => [], 'pagination' => ['more' => false]]);
}

// ---------- Proses Database ----------
try {
    $where = "c.patientId = :patientId AND (c.episodeOfCareStatus NOT IN ('cancelled', 'entered-in-error') OR c.episodeOfCareId = :selected)";
    $parameters = [':patientId' => $patientId, ':selected' => $selectedId];
    if ($keyword !== '') {
        $where .= ' AND (LOWER(c.episodeOfCareTypeName) LIKE :keyword1 OR LOWER(c.episodeOfCareCode) LIKE :keyword2)';
        $parameters[':keyword1'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parameters[':keyword2'] = $parameters[':keyword1'];
    }

    // Ambil satu baris lebih untuk mengetahui halaman berikutnya
    $stmt = $Conn->prepare(
        'SELECT c.episodeOfCareId, c.episodeOfCareTypeName, c.episodeOfCareStatus, c.episodeOfCareStart, c.episodeOfCareEnd
         FROM episode_of_care AS c
         WHERE ' . $where . '
         ORDER BY c.episodeOfCareStart DESC, c.episodeOfCareId DESC LIMIT :limit OFFSET :offset'
    );
    foreach ($parameters as $name => $value) {
        $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage + 1, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $results = [];
    foreach (array_slice($rows, 0, $perPage) as $row) {
        $results[] = ['id' => (int)$row['episodeOfCareId'], 'text' => encounterEpisodeOfCareLabel($row)];
    }
    patientJson(['results' => $results, 'pagination' => ['more' => count($rows) > $perPage]]);
} catch (Throwable $exception) {
    error_log('[Encounter select2 episode of care] ' . $exception->getMessage());
    patientJson(['results' => [], 'pagination' => ['more' => false]], 500);
}
