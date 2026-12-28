<?php
/**
 * Select2CarePlanResume.php
 * Sumber data Select2 fitur Care Plan dengan infinite scroll (10 data per halaman):
 * - type=pasien    : pasien, dicari berdasarkan nama, NIK, atau No.RM
 * - type=nakes     : tenaga medis yang tidak berstatus Dihapus
 * - type=referensi : referensi rencana perawatan, dicari pada nama, display, atau code;
 *                    display, code, dan system ikut dikirim untuk mengisi form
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
if (!carePlanResumeHasAccess('Create Care Plan') && !carePlanResumeHasAccess('Update Care Plan')) {
    carePlanResumeJson($empty);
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
        $sql = 'SELECT CarePlanReferenceId, CarePlanCategoryName, CarePlanCategoryCode, CarePlanCategoryDisplay, CarePlanCategorySystem
                FROM care_plan_reference
                WHERE LOWER(CarePlanCategoryName) LIKE :search OR LOWER(CarePlanCategoryDisplay) LIKE :search2
                      OR LOWER(CarePlanCategoryCode) LIKE :search3
                ORDER BY CarePlanCategoryName ASC, CarePlanReferenceId ASC';
        $params[':search3'] = $like;
    } else {
        carePlanResumeJson($empty);
    }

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
            $results[] = ['id' => (string) $row['patientId'], 'text' => $row['noMedicalRecord'] . ' - ' . $row['name']];
        } elseif ($type === 'nakes') {
            $results[] = ['id' => (string) $row['medicalPersonelId'], 'text' => $row['name'] . ' (' . $row['medicalPersonelCategory'] . ')'];
        } else {
            $results[] = [
                'id'      => (string) $row['CarePlanReferenceId'],
                'text'    => $row['CarePlanCategoryName'] . ' (' . $row['CarePlanCategoryCode'] . ')',
                'display' => (string) $row['CarePlanCategoryDisplay'],
                'code'    => (string) $row['CarePlanCategoryCode'],
                'system'  => (string) $row['CarePlanCategorySystem'],
            ];
        }
    }
    carePlanResumeJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Care Plan Resume select2 ' . $type . '] ' . $exception->getMessage());
    carePlanResumeJson($empty);
}
