<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel observation_result untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Export Observation Resume')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM observation_result')->fetchColumn();
    observationJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Observation Resume count export] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
