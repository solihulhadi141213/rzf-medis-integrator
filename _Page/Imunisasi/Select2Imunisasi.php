<?php
/**
 * Select2Imunisasi.php
 * Sumber data Select2 form imunisasi dengan infinite scroll (10 data per halaman):
 * - type=pasien   : pasien, dicari berdasarkan nama, NIK, atau No.RM
 * - type=vaksin   : referensi imunisasi Active, dicari pada nama vaksin, Kode CVX, Kode KFA, atau display
 * - type=bodysite : tabel body_site, dicari pada nama, display, atau kode
 * - type=nakes    : tenaga medis yang tidak berstatus Dihapus (semua kategori, K7)
 */

require_once __DIR__ . '/Common.php';

// ---------- Ambil Input ----------
$type   = trim((string) ($_GET['type'] ?? ''));
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');
$page   = max(1, (int) ($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;
$like   = '%' . mb_strtolower($search, 'UTF-8') . '%';

// ---------- Akses ----------
if (!imunisasiHasAccess('Tambah Imunisasi') && !imunisasiHasAccess('Edit Imunisasi')) {
    imunisasiJson(['results' => [], 'pagination' => ['more' => false]]);
}

// ---------- Query sesuai tipe ----------
$params = [':search' => $like, ':search2' => $like];
if ($type === 'pasien') {
    $sql = 'SELECT patientId, noMedicalRecord, name
            FROM patient
            WHERE LOWER(noMedicalRecord) LIKE :search OR LOWER(name) LIKE :search2 OR COALESCE(nik, \'\') LIKE :search3
            ORDER BY patientId DESC';
    $params[':search3'] = '%' . $search . '%';
} elseif ($type === 'vaksin') {
    $sql = 'SELECT id_imunisasi_referensi, nama_vaksin, kode_cvx, kode_kemenkes
            FROM imunisasi_referensi
            WHERE status = 1 AND (LOWER(nama_vaksin) LIKE :search OR LOWER(COALESCE(kode_cvx, \'\')) LIKE :search2
                  OR COALESCE(kode_kemenkes, \'\') LIKE :search3 OR LOWER(COALESCE(display_vaksin, \'\')) LIKE :search4)
            ORDER BY nama_vaksin ASC, id_imunisasi_referensi ASC';
    $params[':search3'] = '%' . $search . '%';
    $params[':search4'] = $like;
} elseif ($type === 'bodysite') {
    $sql = 'SELECT id_body_site, body_site_name, body_site_code
            FROM body_site
            WHERE LOWER(body_site_name) LIKE :search OR LOWER(COALESCE(body_site_display, \'\')) LIKE :search2
                  OR LOWER(COALESCE(body_site_code, \'\')) LIKE :search3
            ORDER BY body_site_name ASC, id_body_site ASC';
    $params[':search3'] = $like;
} elseif ($type === 'nakes') {
    $sql = 'SELECT medicalPersonelId, name, medicalPersonelCategory
            FROM medical_personel
            WHERE COALESCE(status, 1) <> 0 AND (LOWER(name) LIKE :search OR COALESCE(nik, \'\') LIKE :search2)
            ORDER BY name ASC, medicalPersonelId ASC';
    $params[':search2'] = '%' . $search . '%';
} else {
    imunisasiJson(['results' => [], 'pagination' => ['more' => false]]);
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
            $results[] = ['id' => (string) $row['patientId'], 'text' => $row['noMedicalRecord'] . ' - ' . $row['name']];
        } elseif ($type === 'vaksin') {
            $codes = array_filter([
                trim((string) $row['kode_kemenkes']) !== '' ? 'KFA ' . $row['kode_kemenkes'] : '',
                trim((string) $row['kode_cvx']) !== '' ? 'CVX ' . $row['kode_cvx'] : '',
            ]);
            $results[] = ['id' => (string) $row['id_imunisasi_referensi'], 'text' => $row['nama_vaksin'] . ($codes ? ' (' . implode(', ', $codes) . ')' : '')];
        } elseif ($type === 'bodysite') {
            $results[] = ['id' => (string) $row['id_body_site'], 'text' => $row['body_site_name'] . ' (' . ($row['body_site_code'] ?: '-') . ')'];
        } else {
            $results[] = ['id' => (string) $row['medicalPersonelId'], 'text' => $row['name'] . ' (' . $row['medicalPersonelCategory'] . ')'];
        }
    }
    imunisasiJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Imunisasi select2 ' . $type . '] ' . $exception->getMessage());
    imunisasiJson(['results' => [], 'pagination' => ['more' => false]]);
}
