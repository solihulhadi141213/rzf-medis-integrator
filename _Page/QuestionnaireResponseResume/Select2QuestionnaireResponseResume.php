<?php
/**
 * Select2QuestionnaireResponseResume.php
 * Sumber data Select2 fitur Questionnaire Response dengan infinite scroll (10 data per halaman):
 * - type=pasien    : pasien, dicari berdasarkan nama, NIK, atau No.RM
 * - type=nakes     : tenaga medis yang tidak berstatus Dihapus
 * - type=kuesioner : kuesioner Aktif; Internal lebih dulu lalu Kemenkes (K2), dicari berdasarkan judul atau kode
 */

require_once __DIR__ . '/Common.php';

// ---------- Ambil Input ----------
$type   = trim((string) ($_GET['type'] ?? ''));
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');
$page   = max(1, min(100, (int) ($_GET['page'] ?? 1)));
$limit  = 10;
$offset = ($page - 1) * $limit;
$like   = '%' . mb_strtolower($search, 'UTF-8') . '%';
$empty  = ['results' => [], 'pagination' => ['more' => false]];

// ---------- Akses ----------
if (!questionnaireResponseResumeHasAccess('Tambah Questionnaire Response') && !questionnaireResponseResumeHasAccess('Edit Questionnaire Response')) {
    questionnaireResponseResumeJson($empty);
}

// ---------- Query sesuai tipe ----------
$params = [':search' => $like, ':search2' => '%' . $search . '%'];
try {
    if ($type === 'pasien') {
        $sql = 'SELECT patientId, noMedicalRecord, name
                FROM patient
                WHERE LOWER(noMedicalRecord) LIKE :search OR LOWER(name) LIKE :search3 OR COALESCE(nik, \'\') LIKE :search2
                ORDER BY patientId DESC';
        $params[':search3'] = $like;
    } elseif ($type === 'nakes') {
        $sql = 'SELECT medicalPersonelId, name, medicalPersonelCategory
                FROM medical_personel
                WHERE COALESCE(status, 1) <> 0 AND (LOWER(name) LIKE :search OR COALESCE(nik, \'\') LIKE :search2)
                ORDER BY name ASC, medicalPersonelId ASC';
    } elseif ($type === 'kuesioner') {
        $sql = 'SELECT id_questionnaire, questionnaireSource, questionnaireCode, questionnaireTitle
                FROM questionnaire
                WHERE status = \'active\' AND (LOWER(questionnaireTitle) LIKE :search OR LOWER(questionnaireCode) LIKE :search3)
                ORDER BY questionnaireSource = \'Kemenkes\' ASC, questionnaireTitle ASC, id_questionnaire ASC';
        $params[':search3'] = $like;
        unset($params[':search2']);
    } else {
        questionnaireResponseResumeJson($empty);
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
                'id'     => (string) $row['id_questionnaire'],
                'text'   => '[' . $row['questionnaireSource'] . '] ' . $row['questionnaireTitle'] . ' (' . $row['questionnaireCode'] . ')',
                'source' => $row['questionnaireSource'],
            ];
        }
    }
    questionnaireResponseResumeJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume select2 ' . $type . '] ' . $exception->getMessage());
    questionnaireResponseResumeJson($empty);
}
