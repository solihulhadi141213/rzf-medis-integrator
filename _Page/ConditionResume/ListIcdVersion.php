<?php
/**
 * ListIcdVersion.php
 * Mengembalikan daftar versi ICD yang tersedia (DISTINCT dari tabel icd) untuk form dan filter.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('List Condition')) {
    conditionJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Proses Database ----------
try {
    conditionJson(['status' => 'success', 'versions' => conditionAvailableIcdVersions()]);
} catch (Throwable $exception) {
    error_log('[Condition Resume ICD versions] ' . $exception->getMessage());
    conditionJson(['status' => 'error', 'message' => 'The ICD version list could not be loaded.'], 500);
}
