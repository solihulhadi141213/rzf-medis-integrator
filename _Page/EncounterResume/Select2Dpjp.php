<?php
/**
 * Select2Dpjp.php
 * Pencarian tenaga medis berstatus terdaftar untuk field DPJP, 10 data per halaman (infinite scroll), urut nama A-Z.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Send Encounter Resume') && !encounterHasAccess('Update Encounter Resume')) {
    patientJson(['results' => [], 'pagination' => ['more' => false]], 403);
}

// ---------- Ambil Input ----------
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100, 'UTF-8') : '';
$page   = max(1, (int) filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
$limit  = 10;
$like   = '%' . mb_strtolower($search, 'UTF-8') . '%';

// ---------- Proses Database ----------
try {
    // Ambil 1 baris lebih untuk mengetahui apakah masih ada halaman berikutnya
    $stmt = $Conn->prepare(
        'SELECT medicalPersonelId, medicalPersonelCode, medicalPersonelCategory, name, id_practitioner
         FROM medical_personel
         WHERE status = 1 AND (LOWER(name) LIKE :search1 OR LOWER(medicalPersonelCode) LIKE :search2)
         ORDER BY name ASC, medicalPersonelId ASC
         LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':search1', $like, PDO::PARAM_STR);
    $stmt->bindValue(':search2', $like, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit + 1, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $results = [];
    foreach (array_slice($rows, 0, $limit) as $row) {
        $text = $row['name'] . ' - ' . $row['medicalPersonelCategory'];
        if (trim((string) ($row['id_practitioner'] ?? '')) === '') {
            $text .= ' [tanpa ID SATUSEHAT]';
        }
        $results[] = ['id' => (string) $row['medicalPersonelId'], 'text' => $text];
    }
    patientJson(['results' => $results, 'pagination' => ['more' => count($rows) > $limit]]);
} catch (Throwable $exception) {
    error_log('[Encounter Resume select2 DPJP] ' . $exception->getMessage());
    patientJson(['results' => [], 'pagination' => ['more' => false]], 500);
}
