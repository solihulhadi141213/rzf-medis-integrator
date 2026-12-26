<?php
/**
 * ListKategori.php
 * Mengembalikan daftar kategori pemeriksaan (distinct categoryName dari referensi aktif).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('List Observation Resume')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Proses Database ----------
try {
    observationJson(['status' => 'success', 'categories' => array_map('strval', observationResumeCategories())]);
} catch (Throwable $exception) {
    error_log('[Observation Resume categories] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The category list could not be loaded.'], 500);
}
