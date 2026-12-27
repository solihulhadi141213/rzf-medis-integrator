<?php
/**
 * Select2EpisodeOfCareResume.php
 * Sumber data Select2 fitur Episode Of Care dengan infinite scroll (10 data per halaman):
 * - type=pasien    : pasien, dicari berdasarkan nama, NIK, atau No.RM
 * - type=diagnosis : diagnosis milik kunjungan awal (parameter encounterId), dicari pada kode/deskripsi ICD
 * - type=referensi : semua referensi episode of care (K2), dicari pada nama, kategori, display, atau kode
 * - type=nakes     : tenaga medis yang tidak berstatus Dihapus
 * - type=kunjungan : kunjungan yang dapat diikat ke EOC (parameter episodeOfCareId): pasien sama,
 *                    belum terikat EOC, dan tanggalnya di dalam periode EOC (K13)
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
$canForm = eocResumeHasAccess('Create Episode Of Care') || eocResumeHasAccess('Update Episode Of Care');
if (!$canForm || ($type === 'kunjungan' && !eocResumeHasAccess('Update Episode Of Care'))) {
    eocResumeJson($empty);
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
    } elseif ($type === 'diagnosis') {
        $encounterId = eocResumePostId('encounterId', $_GET);
        if ($encounterId < 1) {
            eocResumeJson($empty);
        }
        $sql = 'SELECT diagnosisId, icdVersion, icdCode, icdDescription, category, idCondition
                FROM diagnosis
                WHERE encounterId = :encounterId AND (LOWER(icdCode) LIKE :search OR LOWER(icdDescription) LIKE :search2)
                ORDER BY diagnosisId ASC';
        $params[':encounterId'] = $encounterId;
    } elseif ($type === 'referensi') {
        $sql = 'SELECT EpisodeOfCareReferenceId, EpisodeOfCareReferenceName, EpisodeOfCareReferenceCode, EpisodeOfCareReferenceCategory
                FROM episode_of_care_reference
                WHERE LOWER(EpisodeOfCareReferenceName) LIKE :search OR LOWER(EpisodeOfCareReferenceCategory) LIKE :search2
                      OR LOWER(EpisodeOfCareReferenceDisplay) LIKE :search3 OR LOWER(EpisodeOfCareReferenceCode) LIKE :search4
                ORDER BY EpisodeOfCareReferenceName ASC, EpisodeOfCareReferenceId ASC';
        $params[':search3'] = $like;
        $params[':search4'] = $like;
    } elseif ($type === 'nakes') {
        $sql = 'SELECT medicalPersonelId, name, medicalPersonelCategory
                FROM medical_personel
                WHERE COALESCE(status, 1) <> 0 AND (LOWER(name) LIKE :search OR COALESCE(nik, \'\') LIKE :search2)
                ORDER BY name ASC, medicalPersonelId ASC';
        $params[':search2'] = '%' . $search . '%';
    } elseif ($type === 'kunjungan') {
        $episode = eocResumeGetRecord(eocResumePostId('episodeOfCareId', $_GET));
        if (!$episode || in_array((string) $episode['episodeOfCareStatus'], eocResumeClosedStatuses(), true)) {
            eocResumeJson($empty);
        }
        [$lower, $upper] = eocResumeUtcBounds((string) $episode['episodeOfCareStart'], $episode['episodeOfCareEnd']);
        $sql = 'SELECT encounterId, EncounterCode, registrationDatetime, destination
                FROM encounter
                WHERE patientId = :patientId AND episodeOfCareId IS NULL AND registrationDatetime >= :lower'
            . ($upper !== null ? ' AND registrationDatetime < :upper' : '') . '
                  AND (LOWER(EncounterCode) LIKE :search OR LOWER(destination) LIKE :search2)
                ORDER BY registrationDatetime DESC, encounterId DESC';
        $params[':patientId'] = (int) $episode['patientId'];
        $params[':lower'] = $lower;
        if ($upper !== null) {
            $params[':upper'] = $upper;
        }
    } else {
        eocResumeJson($empty);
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
        } elseif ($type === 'diagnosis') {
            $results[] = [
                'id'   => (string) $row['diagnosisId'],
                'text' => eocResumeDiagnosisLabel($row) . (trim((string) $row['idCondition']) === '' ? ' - belum ada ID Condition' : ''),
            ];
        } elseif ($type === 'referensi') {
            $results[] = ['id' => (string) $row['EpisodeOfCareReferenceId'], 'text' => $row['EpisodeOfCareReferenceName'] . ' (' . $row['EpisodeOfCareReferenceCode'] . ')'];
        } elseif ($type === 'nakes') {
            $results[] = ['id' => (string) $row['medicalPersonelId'], 'text' => $row['name'] . ' (' . $row['medicalPersonelCategory'] . ')'];
        } else {
            $results[] = ['id' => (string) $row['encounterId'], 'text' => $row['EncounterCode'] . ' - ' . eocResumeEncounterLabel($row['registrationDatetime'], $row['destination'])];
        }
    }
    eocResumeJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[EOC Resume select2 ' . $type . '] ' . $exception->getMessage());
    eocResumeJson($empty);
}
