<?php
/**
 * Select2Referensi.php
 * Sumber data Select2 dari database lokal dengan infinite scroll (10 data per halaman):
 * - type=kategori    : kategori obat/alkes yang sudah ada (distinct)
 * - type=sediaan     : referensi sediaan dari tabel medication_form_reference
 * - type=numerator   : satuan numerator dari tabel medication_numerator
 * - type=denominator : satuan denominator dari tabel medication_denominator
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (
    !medicationHasAccess('Create Medication (Non Racikan)')
    && !medicationHasAccess('Update Medication')
) {
    medicationJson(['results' => [], 'pagination' => ['more' => false]]);
}

// ---------- Ambil Input ----------
$type   = trim((string) ($_GET['type'] ?? ''));
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');
$page   = max(1, (int) ($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;
$like   = '%' . mb_strtolower($search, 'UTF-8') . '%';

// ---------- Query sesuai tipe referensi ----------
$queries = [
    'kategori' => "SELECT DISTINCT medicationCategory AS id, medicationCategory AS text
                   FROM medication
                   WHERE medicationCategory <> '' AND LOWER(medicationCategory) LIKE :search
                   ORDER BY medicationCategory ASC",
    'sediaan' => 'SELECT medicationFormName AS id, medicationFormName AS text, medicationFormCode AS code,
                         medicationFormDisplay AS display, medicationFormSystem AS system_url, medicationFormGroup AS form_group
                  FROM medication_form_reference
                  WHERE LOWER(CONCAT_WS(\' \', medicationFormName, medicationFormCode, medicationFormDisplay)) LIKE :search
                  ORDER BY medicationFormName ASC',
    'numerator' => 'SELECT medicationNumeratorId AS id, medicationNumeratorCode AS code, medicationNumeratorUnit AS unit_name,
                           medicationNumeratorName AS local_name
                    FROM medication_numerator
                    WHERE LOWER(CONCAT_WS(\' \', medicationNumeratorName, medicationNumeratorUnit, medicationNumeratorCode)) LIKE :search
                    ORDER BY medicationNumeratorUnit ASC',
    'denominator' => 'SELECT medicationDenominatorId AS id, medicationDenominatorCode AS code, medicationDenominatorDisplay AS unit_name,
                             medicationDenominatorName AS local_name
                      FROM medication_denominator
                      WHERE LOWER(CONCAT_WS(\' \', medicationDenominatorName, medicationDenominatorDisplay, medicationDenominatorCode)) LIKE :search
                      ORDER BY medicationDenominatorDisplay ASC',
];
if (!isset($queries[$type])) {
    medicationJson(['results' => [], 'pagination' => ['more' => false]]);
}

// ---------- Proses Database ----------
try {
    // Ambil 1 baris lebih untuk mengetahui apakah masih ada halaman berikutnya
    $stmt = $Conn->prepare($queries[$type] . ' LIMIT :limit OFFSET :offset');
    $stmt->bindValue(':search', $like, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit + 1, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $more = count($rows) > $limit;
    $rows = array_slice($rows, 0, $limit);

    $results = [];
    foreach ($rows as $row) {
        if ($type === 'kategori') {
            $results[] = ['id' => (string) $row['id'], 'text' => (string) $row['text']];
        } elseif ($type === 'sediaan') {
            $results[] = [
                'id'      => (string) $row['id'],
                'text'    => $row['text'] . ' (' . $row['code'] . ')',
                'code'    => (string) $row['code'],
                'display' => (string) $row['display'],
                'system'  => (string) $row['system_url'],
            ];
        } else {
            $results[] = [
                'id'   => (string) $row['id'],
                'text' => $row['unit_name'] . ' (' . $row['code'] . ') - ' . $row['local_name'],
                'code' => (string) $row['code'],
                'name' => (string) $row['unit_name'],
            ];
        }
    }

    medicationJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (Throwable $exception) {
    error_log('[Medication select2 ' . $type . '] ' . $exception->getMessage());
    medicationJson(['results' => [], 'pagination' => ['more' => false]]);
}
