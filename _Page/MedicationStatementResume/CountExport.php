<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel medication_statement untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationStatementResumeHasAccess('Export Medication Statement')) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM medication_statement')->fetchColumn();
    medicationStatementResumeJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Medication Statement Resume count export] ' . $exception->getMessage());
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
