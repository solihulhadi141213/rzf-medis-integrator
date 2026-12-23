<?php
/**
 * CountExport.php
 * Mengembalikan jumlah total baris data obat & alkes terbaru untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('List Medication')) {
    medicationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM medication')->fetchColumn();
    medicationJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Medication count export] ' . $exception->getMessage());
    medicationJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
