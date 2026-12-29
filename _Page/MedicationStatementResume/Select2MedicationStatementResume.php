<?php
/**
 * Select2MedicationStatementResume.php
 * Sumber data Select2 fitur Medication Statement dengan infinite scroll (10 data per halaman):
 * - type=pasien : pasien, dicari berdasarkan nama, NIK, atau No.RM
 * - type=nakes  : tenaga medis yang tidak berstatus Dihapus
 * - type=kfa    : produk farmasi KFA dari SATUSEHAT (minimal 3 karakter); code, display, dan system ikut dikirim untuk mengisi form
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

// ---------- Akses (pencarian KFA memakai izin Tambah/Edit fitur ini) ----------
if (!medicationStatementResumeHasAccess('Tambah Medication Statement') && !medicationStatementResumeHasAccess('Edit Medication Statement')) {
    medicationStatementResumeJson($empty);
}

// ---------- Pencarian KFA ke SATUSEHAT ----------
if ($type === 'kfa') {
    if (mb_strlen($search, 'UTF-8') < 3) {
        medicationStatementResumeJson($empty);
    }
    try {
        [$httpCode, $body] = medicationStatementResumeHttp(medicationStatementResumeSatusehatContext(), 'GET', '/kfa-v2/products/all', [
            'keyword'      => $search,
            'page'         => $page,
            'size'         => $limit,
            'product_type' => 'farmasi',
        ]);
        if ($httpCode !== 200) {
            medicationStatementResumeJson($empty + ['message' => 'SATUSEHAT returned HTTP ' . $httpCode . '.']);
        }
        $results = [];
        foreach (($body['items']['data'] ?? []) as $item) {
            $code = trim((string) ($item['kfa_code'] ?? ''));
            $name = trim((string) ($item['name'] ?? ''));
            if ($code === '' || $name === '' || !preg_match('/^\d{1,50}$/', $code)) {
                continue;
            }
            $results[] = [
                'id'      => $code,
                'text'    => $code . ' - ' . $name,
                'code'    => $code,
                'display' => mb_substr($name, 0, 255, 'UTF-8'),
                'system'  => medicationStatementResumeKfaSystem(),
            ];
        }
        medicationStatementResumeJson(['results' => $results, 'pagination' => ['more' => ((int) ($body['total'] ?? 0)) > $page * $limit]]);
    } catch (Throwable $exception) {
        error_log('[Medication Statement Resume KFA search] ' . $exception->getMessage());
        medicationStatementResumeJson($empty + ['message' => 'Unable to reach SATUSEHAT right now.']);
    }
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
    } else {
        medicationStatementResumeJson($empty);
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
        } else {
            $results[] = ['id' => (string) $row['medicalPersonelId'], 'text' => $row['name'] . ' (' . $row['medicalPersonelCategory'] . ')'];
        }
    }
    medicationStatementResumeJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Medication Statement Resume select2 ' . $type . '] ' . $exception->getMessage());
    medicationStatementResumeJson($empty);
}
