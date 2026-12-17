<?php
/**
 * Select2Category.php
 * Mengembalikan maksimal 10 kategori unik dari tabel medication_form_reference untuk Select2.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (
    !medicationFormHasAccess('List Medication Form')
    && !medicationFormHasAccess('Create Medication Form')
    && !medicationFormHasAccess('Update Medication Form')
) {
    medicationFormJson(['results' => []]);
}

// ---------- Ambil Input ----------
$search = trim((string) ($_GET['q'] ?? ($_GET['term'] ?? '')));

// ---------- Query Database ----------
try {
    if ($search !== '') {
        $stmt = $Conn->prepare(
            "SELECT DISTINCT medicationFormCategory
             FROM medication_form_reference
             WHERE medicationFormCategory <> ''
             AND LOWER(medicationFormCategory) LIKE :search
             ORDER BY medicationFormCategory ASC
             LIMIT 10"
        );
        $stmt->bindValue(':search', '%' . mb_strtolower($search, 'UTF-8') . '%', PDO::PARAM_STR);
        $stmt->execute();
    } else {
        $stmt = $Conn->query(
            "SELECT DISTINCT medicationFormCategory
             FROM medication_form_reference
             WHERE medicationFormCategory <> ''
             ORDER BY medicationFormCategory ASC
             LIMIT 10"
        );
    }

    $results = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $category) {
        $categoryText = trim((string) $category);
        if ($categoryText !== '') {
            $results[] = [
                'id'   => $categoryText,
                'text' => $categoryText,
            ];
        }
    }

    medicationFormJson(['results' => $results]);
} catch (Throwable $exception) {
    error_log('[MedicationForm select2 category] ' . $exception->getMessage());
    medicationFormJson(['results' => []]);
}
