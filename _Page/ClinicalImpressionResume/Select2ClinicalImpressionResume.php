<?php
/**
 * Select2ClinicalImpressionResume.php
 * Sumber data Select2 fitur Clinical Impression dengan infinite scroll (10 data per halaman):
 * - type=pasien      : pasien, dicari berdasarkan nama, NIK, atau No.RM
 * - type=nakes       : tenaga medis yang tidak berstatus Dihapus
 * - type=referensi   : referensi clinical impression; name, code, display, dan system ikut dikirim untuk mengisi form
 * - type=investigasi : data sumber investigasi (resource_type) milik pasien + kunjungan yang sudah memiliki ID SATUSEHAT
 */

require_once __DIR__ . '/Common.php';

// ---------- Ambil Input ----------
$type   = trim((string) ($_GET['type'] ?? ''));
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');
$page   = max(1, (int) ($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;
$like   = '%' . mb_strtolower($search, 'UTF-8') . '%';
$empty  = ['results' => [], 'pagination' => ['more' => false]];

// ---------- Akses ----------
if (!clinicalImpressionResumeHasAccess('Tambah Clinical Impression Resume') && !clinicalImpressionResumeHasAccess('Edit Clinical Impression Resume')) {
    clinicalImpressionResumeJson($empty);
}

// ---------- Query sesuai tipe ----------
$params = [':search' => $like, ':search2' => $like];
try {
    if ($type === 'pasien') {
        $sql = 'SELECT patientId, noMedicalRecord, name
                FROM patient
                WHERE LOWER(noMedicalRecord) LIKE :search OR LOWER(name) LIKE :search2 OR COALESCE(nik, \'\') LIKE :search3
                ORDER BY patientId DESC';
        $params[':search3'] = '%' . $search . '%';
    } elseif ($type === 'nakes') {
        $sql = 'SELECT medicalPersonelId, name, medicalPersonelCategory
                FROM medical_personel
                WHERE COALESCE(status, 1) <> 0 AND (LOWER(name) LIKE :search OR COALESCE(nik, \'\') LIKE :search2)
                ORDER BY name ASC, medicalPersonelId ASC';
        $params[':search2'] = '%' . $search . '%';
    } elseif ($type === 'referensi') {
        $sql = 'SELECT id_clinical_impression_reference, clinical_impression_name, clinical_impression_code,
                       clinical_impression_display, clinical_impression_system
                FROM clinical_impression_reference
                WHERE LOWER(clinical_impression_name) LIKE :search OR LOWER(clinical_impression_display) LIKE :search2
                      OR LOWER(clinical_impression_code) LIKE :search3
                ORDER BY clinical_impression_name ASC, id_clinical_impression_reference ASC';
        $params[':search3'] = $like;
    } elseif ($type === 'investigasi') {
        $source = clinicalImpressionResumeInvestigationSourceSql(trim((string) ($_GET['resource_type'] ?? '')));
        $patientId = (int) ($_GET['patientId'] ?? 0);
        $encounterId = (int) ($_GET['encounterId'] ?? 0);
        if ($source === null || $patientId < 1 || $encounterId < 1) {
            clinicalImpressionResumeJson($empty);
        }
        $sql = 'SELECT resourceId, label, sortAt FROM (' . $source . ') s
                WHERE LOWER(COALESCE(s.label, \'\')) LIKE :search OR LOWER(s.resourceId) LIKE :search2
                ORDER BY s.sortAt DESC, s.resourceId ASC';
        $params[':patientId'] = $patientId;
        $params[':encounterId'] = $encounterId;
    } else {
        clinicalImpressionResumeJson($empty);
    }

    // Ambil 1 baris lebih untuk mengetahui apakah masih ada halaman berikutnya
    $stmt = $Conn->prepare($sql . ' LIMIT :limit OFFSET :offset');
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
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
            $results[] = ['id' => (string) $row['patientId'], 'text' => $row['noMedicalRecord'] . ' - ' . $row['name']];
        } elseif ($type === 'nakes') {
            $results[] = ['id' => (string) $row['medicalPersonelId'], 'text' => $row['name'] . ' (' . $row['medicalPersonelCategory'] . ')'];
        } elseif ($type === 'referensi') {
            $results[] = [
                'id'      => (string) $row['id_clinical_impression_reference'],
                'text'    => $row['clinical_impression_name'] . ' (' . $row['clinical_impression_code'] . ')',
                'name'    => (string) $row['clinical_impression_name'],
                'code'    => (string) $row['clinical_impression_code'],
                'display' => (string) $row['clinical_impression_display'],
                'system'  => (string) $row['clinical_impression_system'],
            ];
        } else {
            $label = clinicalImpressionResumeInvestigationSourceLabel((string) ($_GET['resource_type'] ?? ''), $row);
            $results[] = ['id' => (string) $row['resourceId'], 'text' => $label, 'label' => $label];
        }
    }
    clinicalImpressionResumeJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume select2 ' . $type . '] ' . $exception->getMessage());
    clinicalImpressionResumeJson($empty);
}
