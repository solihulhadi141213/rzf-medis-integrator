<?php
/**
 * Select2ProcedureResume.php
 * Sumber data Select2 form tindakan dengan infinite scroll (10 data per halaman):
 * - type=pasien    : pasien, dicari berdasarkan nama, NIK, atau No.RM
 * - type=referensi : referensi tindakan aktif, dicari pada nama, kategori, kode SNOMED, atau ICD9
 * - type=alasan    : kode alasan dari tabel icd sesuai versi (parameter version), dicari pada kode/deskripsi
 * - type=nakes     : tenaga medis yang tidak berstatus Dihapus (performer)
 */

require_once __DIR__ . '/Common.php';

// ---------- Ambil Input ----------
$type   = trim((string) ($_GET['type'] ?? ''));
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');
$page   = max(1, (int) ($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;
$like   = '%' . mb_strtolower($search, 'UTF-8') . '%';

// ---------- Akses (nakes juga dipakai form performer) ----------
$canForm = procedureResumeHasAccess('Create Procedure') || procedureResumeHasAccess('Update Procedure');
$canPerformer = procedureResumeHasAccess('Add Performer') || procedureResumeHasAccess('Update Performer');
if (!$canForm && !($type === 'nakes' && $canPerformer)) {
    procedureResumeJson(['results' => [], 'pagination' => ['more' => false]]);
}

// ---------- Query sesuai tipe ----------
$params = [':search' => $like];
if ($type === 'pasien') {
    $sql = 'SELECT patientId, noMedicalRecord, name
            FROM patient
            WHERE LOWER(noMedicalRecord) LIKE :search OR LOWER(name) LIKE :search2 OR nik LIKE :search3
            ORDER BY patientId DESC';
    $params[':search2'] = $like;
    $params[':search3'] = '%' . $search . '%';
} elseif ($type === 'referensi') {
    $sql = 'SELECT procedureReferenceId, procedureName, procedureCategoryName, icd9Code
            FROM procedure_reference
            WHERE status = 1 AND (LOWER(procedureName) LIKE :search OR LOWER(COALESCE(procedureCategoryName, \'\')) LIKE :search2
                  OR LOWER(COALESCE(procedureCode, \'\')) LIKE :search3 OR LOWER(COALESCE(icd9Code, \'\')) LIKE :search4)
            ORDER BY procedureName ASC, procedureReferenceId ASC';
    $params[':search2'] = $like;
    $params[':search3'] = $like;
    $params[':search4'] = $like;
} elseif ($type === 'alasan') {
    $version = trim((string) ($_GET['version'] ?? ''));
    if (!in_array($version, procedureResumeReasonVersions(), true)) {
        procedureResumeJson(['results' => [], 'pagination' => ['more' => false]]);
    }
    $sql = 'SELECT id_icd, kode, long_des
            FROM icd
            WHERE icd = :version AND (LOWER(kode) LIKE :search OR LOWER(long_des) LIKE :search2 OR LOWER(short_des) LIKE :search3)
            ORDER BY kode ASC';
    $params[':version'] = $version;
    $params[':search2'] = $like;
    $params[':search3'] = $like;
} elseif ($type === 'nakes') {
    $sql = 'SELECT medicalPersonelId, name, medicalPersonelCategory
            FROM medical_personel
            WHERE COALESCE(status, 1) <> 0 AND (LOWER(name) LIKE :search OR COALESCE(nik, \'\') LIKE :search2)
            ORDER BY name ASC, medicalPersonelId ASC';
    $params[':search2'] = '%' . $search . '%';
} else {
    procedureResumeJson(['results' => [], 'pagination' => ['more' => false]]);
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
        } elseif ($type === 'referensi') {
            $results[] = [
                'id'   => (string) $row['procedureReferenceId'],
                'text' => $row['procedureName'] . ' (' . ($row['procedureCategoryName'] ?: '-') . ')' . (trim((string) $row['icd9Code']) !== '' ? ' - ICD9 ' . $row['icd9Code'] : ''),
            ];
        } elseif ($type === 'alasan') {
            $results[] = ['id' => (string) $row['id_icd'], 'text' => $row['kode'] . ' - ' . $row['long_des']];
        } else {
            $results[] = ['id' => (string) $row['medicalPersonelId'], 'text' => $row['name'] . ' (' . $row['medicalPersonelCategory'] . ')'];
        }
    }
    procedureResumeJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Procedure Resume select2 ' . $type . '] ' . $exception->getMessage());
    procedureResumeJson(['results' => [], 'pagination' => ['more' => false]]);
}
