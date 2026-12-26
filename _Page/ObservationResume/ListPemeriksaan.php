<?php
/**
 * ListPemeriksaan.php
 * Mengembalikan daftar jenis pemeriksaan aktif berdasarkan kategori pemeriksaan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses (dipakai oleh form dan filter) ----------
if (!observationHasAccess('List Observation Resume')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$category = mb_substr(observationInput('categoryName'), 0, 255, 'UTF-8');
if ($category === '') {
    observationJson(['status' => 'success', 'references' => []]);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (observationResumeReferencesByCategory($category) as $reference) {
        $options[] = [
            'id'   => (int) $reference['observationReferenceId'],
            'text' => (string) $reference['observationName'],
        ];
    }
    observationJson(['status' => 'success', 'references' => $options]);
} catch (Throwable $exception) {
    error_log('[Observation Resume references] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation list could not be loaded.'], 500);
}
