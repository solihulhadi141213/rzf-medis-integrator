<?php
/**
 * Select2ConditionResume.php
 * Sumber data Select2 form diagnosis dengan infinite scroll (10 data per halaman):
 * - type=pasien : pasien, dicari berdasarkan nama, NIK, atau No.RM
 * - type=dokter : tenaga medis berkategori Dokter Umum/Dokter Spesialis yang tidak berstatus Dihapus
 * - type=icd    : kode diagnosis dari tabel icd sesuai versi (parameter version), dicari pada kode/deskripsi
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('Create Condition') && !conditionHasAccess('Update Condition')) {
    conditionJson(['results' => [], 'pagination' => ['more' => false]]);
}

// ---------- Ambil Input ----------
$type   = trim((string) ($_GET['type'] ?? ''));
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');
$page   = max(1, (int) ($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;
$like   = '%' . mb_strtolower($search, 'UTF-8') . '%';

// ---------- Query sesuai tipe ----------
$params = [':search' => $like];
if ($type === 'pasien') {
    $sql = 'SELECT patientId, noMedicalRecord, name
            FROM patient
            WHERE LOWER(noMedicalRecord) LIKE :search OR LOWER(name) LIKE :search2 OR nik LIKE :search3
            ORDER BY patientId DESC';
    $params[':search2'] = $like;
    $params[':search3'] = '%' . $search . '%';
} elseif ($type === 'dokter') {
    $sql = 'SELECT medicalPersonelId, name, medicalPersonelCategory
            FROM medical_personel
            WHERE COALESCE(status, 1) <> 0 AND medicalPersonelCategory IN (\'Dokter Umum\', \'Dokter Spesialis\')
              AND LOWER(name) LIKE :search
            ORDER BY name ASC, medicalPersonelId ASC';
} elseif ($type === 'icd') {
    $version = trim((string) ($_GET['version'] ?? ''));
    if (!in_array($version, conditionIcdVersions(), true)) {
        conditionJson(['results' => [], 'pagination' => ['more' => false]]);
    }
    $sql = 'SELECT id_icd, kode, long_des
            FROM icd
            WHERE icd = :version AND (LOWER(kode) LIKE :search OR LOWER(long_des) LIKE :search2 OR LOWER(short_des) LIKE :search3)
            ORDER BY kode ASC';
    $params[':version'] = $version;
    $params[':search2'] = $like;
    $params[':search3'] = $like;
} else {
    conditionJson(['results' => [], 'pagination' => ['more' => false]]);
}

// ---------- Proses Database ----------
try {
    // Ambil 1 baris lebih untuk mengetahui apakah masih ada halaman berikutnya
    $stmt = $Conn->prepare($sql . ' LIMIT :limit OFFSET :offset');
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit + 1, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $more = count($rows) > $limit;
    $rows = array_slice($rows, 0, $limit);

    $results = [];
    foreach ($rows as $row) {
        if ($type === 'pasien') {
            $results[] = ['id' => (string) $row['noMedicalRecord'], 'text' => $row['noMedicalRecord'] . ' - ' . $row['name'], 'patientId' => (int) $row['patientId']];
        } elseif ($type === 'dokter') {
            $results[] = ['id' => (string) $row['medicalPersonelId'], 'text' => $row['name'] . ' (' . $row['medicalPersonelCategory'] . ')'];
        } else {
            $results[] = ['id' => (string) $row['id_icd'], 'text' => $row['kode'] . ' - ' . $row['long_des']];
        }
    }
    conditionJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Condition Resume select2 ' . $type . '] ' . $exception->getMessage());
    conditionJson(['results' => [], 'pagination' => ['more' => false]]);
}
