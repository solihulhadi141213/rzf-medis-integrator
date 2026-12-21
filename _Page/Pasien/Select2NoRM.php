<?php
/**
 * Select2NoRM.php
 * Sumber data Select2 No.RM pasien (pencarian, 10 data per halaman, infinity scroll).
 * Mode `mother` : hanya pasien bukan bayi, menyertakan NIK untuk mengisi NIK bayi.
 * Mode `old`    : seluruh pasien, untuk field No.RM Lama.
 * Response: { results: [{id, text, nik}], pagination: { more } }
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Create Patient') && !patientHasAccess('Update Patient')) {
    patientJson(['results' => [], 'pagination' => ['more' => false]], 403);
}

// ---------- Ambil Input ----------
$mode = ($_GET['mode'] ?? '') === 'mother' ? 'mother' : 'old';
$keywordInput = $_GET['keyword'] ?? '';
$keyword = is_string($keywordInput) ? trim($keywordInput) : '';
$page = max(1, (int)filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
$excludeId = (int)filter_var($_GET['exclude_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$perPage = 10;

// ---------- Proses Database ----------
try {
    $where = ['1 = 1'];
    $parameters = [];
    if ($mode === 'mother') {
        $where[] = 'isInfant = 0';
    }
    if ($excludeId > 0) {
        $where[] = 'patientId <> :exclude';
        $parameters[':exclude'] = $excludeId;
    }
    if ($keyword !== '') {
        $where[] = '(LOWER(noMedicalRecord) LIKE :keyword1 OR LOWER(name) LIKE :keyword2)';
        $parameters[':keyword1'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parameters[':keyword2'] = $parameters[':keyword1'];
    }

    // Ambil satu baris lebih untuk mengetahui halaman berikutnya
    $stmt = $Conn->prepare(
        'SELECT noMedicalRecord, name, nik FROM patient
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
            'id'   => (string)$row['noMedicalRecord'],
            'text' => $row['noMedicalRecord'] . ' - ' . $row['name'],
            'nik'  => (string)($row['nik'] ?? ''),
        ];
    }
    patientJson(['results' => $results, 'pagination' => ['more' => count($rows) > $perPage]]);
} catch (Throwable $exception) {
    error_log('[Patient select2 RM] ' . $exception->getMessage());
    patientJson(['results' => [], 'pagination' => ['more' => false]], 500);
}
