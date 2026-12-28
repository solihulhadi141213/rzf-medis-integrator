<?php
/**
 * CountExport.php
 * Jumlah seluruh baris tabel clinical_impression_reference untuk modal Export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionReferenceHasAccess('Export Clinical Impression Reference')) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Hitung ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM clinical_impression_reference')->fetchColumn();
    clinicalImpressionReferenceJson(['status' => 'success', 'total' => $total]);
} catch (Throwable $exception) {
    error_log('[ClinicalImpressionReference count export] ' . $exception->getMessage());
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The number of rows could not be counted.'], 500);
}
