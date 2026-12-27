<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel tindakan untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Export Procedure')) {
    procedureResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM procedure_encounter')->fetchColumn();
    procedureResumeJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Procedure Resume count export] ' . $exception->getMessage());
    procedureResumeJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
