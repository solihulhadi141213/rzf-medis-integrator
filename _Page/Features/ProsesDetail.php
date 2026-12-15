<?php
/**
 * ProsesDetail.php
 * Memuat detail kode fitur atau pratinjau sebelum menghapusnya.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
$action = featurePost('action', 20);
$allowedActions = [
    'detail' => 'Detail Kode Fitur',
    'delete_preview' => 'Delete Kode Fitur',
];
if (!isset($allowedActions[$action])) {
    featureJson(['status' => 'error', 'message' => 'The requested feature action is invalid.'], 422);
}
featureRequireAccess($allowedActions[$action]);
featureRequireCsrf();

// ---------- Validasi identitas data ----------
$id = filter_var(featurePost('id_service_feature', 20), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    featureJson(['status' => 'error', 'message' => 'The feature code ID is invalid.'], 422);
}

// ---------- Ambil detail dan referensi izin ----------
try {
    $record = featureGetRecord((int) $id);
    if (!$record) {
        featureJson(['status' => 'error', 'message' => 'The feature code was not found.'], 404);
    }

    $record['id_service_feature'] = (int) $record['id_service_feature'];
    $record['reference_counts'] = featureGetReferenceCounts((int) $id);
    featureJson(['status' => 'success', 'data' => $record]);
} catch (Throwable $exception) {
    error_log('[Feature code detail] ' . $exception->getMessage());
    featureJson(['status' => 'error', 'message' => 'The feature code details could not be loaded.'], 500);
}
