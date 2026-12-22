<?php
/**
 * Select2Dpjp.php
 * Pencarian tenaga medis (tabel `medical_personel`, status terdaftar) untuk field DPJP, 10 data per halaman.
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
    $where = 'status = 1';
    $parameters = [];
    if ($keyword !== '') {
        $where .= ' AND (LOWER(name) LIKE :keyword1 OR LOWER(medicalPersonelCode) LIKE :keyword2 OR LOWER(medicalPersonelCategory) LIKE :keyword3)';
        $parameters[':keyword1'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parameters[':keyword2'] = $parameters[':keyword1'];
        $parameters[':keyword3'] = $parameters[':keyword1'];
    }

    // Ambil satu baris lebih untuk mengetahui halaman berikutnya
    $stmt = $Conn->prepare(
        'SELECT medicalPersonelId, medicalPersonelCode, medicalPersonelCategory, name, id_practitioner
         FROM medical_personel
         WHERE ' . $where . '
         ORDER BY name ASC LIMIT :limit OFFSET :offset'
    );
    foreach ($parameters as $name => $value) {
        $stmt->bindValue($name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage + 1, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $results = [];
    foreach (array_slice($rows, 0, $perPage) as $row) {
        $text = $row['name'] . ' - ' . $row['medicalPersonelCategory'] . ' (' . $row['medicalPersonelCode'] . ')';
        if (($row['id_practitioner'] ?? '') === '') {
            $text .= ' [tanpa ID SATUSEHAT]';
        }
        $results[] = ['id' => (int)$row['medicalPersonelId'], 'text' => $text];
    }
    patientJson(['results' => $results, 'pagination' => ['more' => count($rows) > $perPage]]);
} catch (Throwable $exception) {
    error_log('[Encounter select2 DPJP] ' . $exception->getMessage());
    patientJson(['results' => [], 'pagination' => ['more' => false]], 500);
}
