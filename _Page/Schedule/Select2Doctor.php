<?php
/**
 * Select2Doctor.php
 * Referensi dokter (tenaga medis kategori Dokter, status terdaftar) untuk Select2 (pencarian dan paging).
 * Response: { results: [{id, text}], pagination: { more } }
 */

require_once __DIR__ . '/Common.php';

if (!scheduleHasAccess('Create Schedule') && !scheduleHasAccess('Update Schedule')) {
    scheduleJson(['results' => [], 'pagination' => ['more' => false]]);
}

$keyword = trim((string)($_GET['keyword'] ?? ''));
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

try {
    $where  = "WHERE status = 1 AND medicalPersonelCategory LIKE 'Dokter%'";
    $params = [];
    if ($keyword !== '') {
        $where .= ' AND (LOWER(name) LIKE :keyword1 OR LOWER(medicalPersonelCode) LIKE :keyword2)';
        $params[':keyword1'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $params[':keyword2'] = $params[':keyword1'];
    }

    // Ambil satu baris lebih untuk mengetahui apakah masih ada halaman berikutnya
    $stmt = $Conn->prepare(
        "SELECT medicalPersonelId, medicalPersonelCode, medicalPersonelCategory, name FROM medical_personel $where
         ORDER BY name ASC LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage + 1, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $more    = count($rows) > $perPage;
    $results = [];
    foreach (array_slice($rows, 0, $perPage) as $row) {
        $results[] = [
            'id'   => (int)$row['medicalPersonelId'],
            'text' => $row['name'] . ' - ' . $row['medicalPersonelCategory'] . ' (' . $row['medicalPersonelCode'] . ')',
        ];
    }
    scheduleJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Schedule select2 doctor] ' . $exception->getMessage());
    scheduleJson(['results' => [], 'pagination' => ['more' => false]]);
}
