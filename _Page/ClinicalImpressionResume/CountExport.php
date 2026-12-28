<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel clinical_impression untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionResumeHasAccess('Export Clinical Impression Resume')) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM clinical_impression')->fetchColumn();
    clinicalImpressionResumeJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume count export] ' . $exception->getMessage());
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
