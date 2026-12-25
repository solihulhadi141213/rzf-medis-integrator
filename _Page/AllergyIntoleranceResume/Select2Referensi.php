<?php
/**
 * Select2Referensi.php
 * Sumber data Select2 form alergi dengan infinite scroll (10 data per halaman):
 * - type=pasien   : pasien, dicari berdasarkan nama, NIK, atau No.RM
 * - type=dokter   : tenaga medis terdaftar (status bukan Dihapus), urut nama A-Z
 * - type=allergen : referensi allergen sesuai kategori (parameter category), urut nama A-Z
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergyHasAccess('Create Allergy') && !allergyHasAccess('Update Allergy')) {
    allergyJson(['results' => [], 'pagination' => ['more' => false]]);
}

// ---------- Ambil Input ----------
$type     = trim((string) ($_GET['type'] ?? ''));
$search   = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');
$category = trim((string) ($_GET['category'] ?? ''));
$page     = max(1, (int) ($_GET['page'] ?? 1));
$limit    = 10;
$offset   = ($page - 1) * $limit;
$like     = '%' . mb_strtolower($search, 'UTF-8') . '%';

// ---------- Query sesuai tipe ----------
$params = [':search' => $like];
if ($type === 'pasien') {
    $sql = 'SELECT patientId, noMedicalRecord, name, nik
            FROM patient
            WHERE LOWER(noMedicalRecord) LIKE :search OR LOWER(name) LIKE :search2 OR nik LIKE :search3
            ORDER BY patientId DESC';
    $params[':search2'] = $like;
    $params[':search3'] = '%' . $search . '%';
} elseif ($type === 'dokter') {
    $sql = 'SELECT medicalPersonelId, name, medicalPersonelCategory
            FROM medical_personel
            WHERE status <> 0 AND LOWER(name) LIKE :search
            ORDER BY name ASC, medicalPersonelId ASC';
} elseif ($type === 'allergen') {
    if (!isset(allergyCategories()[$category])) {
        allergyJson(['results' => [], 'pagination' => ['more' => false]]);
    }
    $sql = 'SELECT allergenName, allergenCode, allergenDisplay, allergenSystem
            FROM allergen
            WHERE allergenCategory = :category AND LOWER(allergenName) LIKE :search
            ORDER BY allergenName ASC, AllergenId ASC';
    $params[':category'] = $category;
} else {
    allergyJson(['results' => [], 'pagination' => ['more' => false]]);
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
            $results[] = [
                'id'        => (string) $row['noMedicalRecord'],
                'text'      => $row['noMedicalRecord'] . ' - ' . $row['name'],
                'patientId' => (int) $row['patientId'],
                'name'      => (string) $row['name'],
            ];
        } elseif ($type === 'dokter') {
            $results[] = [
                'id'   => (string) $row['medicalPersonelId'],
                'text' => $row['name'] . ' (' . $row['medicalPersonelCategory'] . ')',
            ];
        } else {
            $results[] = [
                'id'      => (string) $row['allergenName'],
                'text'    => (string) $row['allergenName'],
                'code'    => (string) ($row['allergenCode'] ?? ''),
                'display' => (string) ($row['allergenDisplay'] ?? ''),
                'system'  => (string) ($row['allergenSystem'] ?? ''),
            ];
        }
    }
    allergyJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Allergy select2 ' . $type . '] ' . $exception->getMessage());
    allergyJson(['results' => [], 'pagination' => ['more' => false]]);
}
