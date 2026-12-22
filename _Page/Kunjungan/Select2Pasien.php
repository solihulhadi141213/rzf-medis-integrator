<?php
/**
 * Select2Pasien.php
 * Pencarian pasien untuk Select2 berdasarkan No.RM, nama, atau NIK (10 data per halaman).
 * Parameter `id` mengambil satu pasien (dipakai setelah pasien baru ditambahkan dari modal kunjungan).
 * Response: { results: [{id, text, rm, name, nik, category}], pagination: { more } }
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
$patientId = (int)filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$perPage = 10;

// ---------- Proses Database ----------
try {
    $where = ['1 = 1'];
    $parameters = [];
    if ($patientId > 0) {
        $where[] = 'patientId = :id';
        $parameters[':id'] = $patientId;
    } elseif ($keyword !== '') {
        $where[] = '(LOWER(noMedicalRecord) LIKE :keyword1 OR LOWER(name) LIKE :keyword2 OR nik LIKE :keyword3)';
        $parameters[':keyword1'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parameters[':keyword2'] = $parameters[':keyword1'];
        $parameters[':keyword3'] = '%' . $keyword . '%';
    }

    // Ambil satu baris lebih untuk mengetahui halaman berikutnya
    $stmt = $Conn->prepare(
        'SELECT patientId, noMedicalRecord, name, nik, isInfant FROM patient
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY patientId DESC LIMIT :limit OFFSET :offset'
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
        $results[] = [
            'id'       => (int)$row['patientId'],
            'text'     => $row['noMedicalRecord'] . ' - ' . $row['name'],
            'rm'       => (string)$row['noMedicalRecord'],
            'name'     => (string)$row['name'],
            'nik'      => patientMaskNik($row['nik']),
            'category' => patientCategoryLabel($row['isInfant']),
        ];
    }
    patientJson(['results' => $results, 'pagination' => ['more' => count($rows) > $perPage]]);
} catch (Throwable $exception) {
    error_log('[Encounter select2 patient] ' . $exception->getMessage());
    patientJson(['results' => [], 'pagination' => ['more' => false]], 500);
}
