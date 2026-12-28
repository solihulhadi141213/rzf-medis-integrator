<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel care_plan untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanResumeHasAccess('Export Care Plan')) {
    carePlanResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM care_plan')->fetchColumn();
    carePlanResumeJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Care Plan Resume count export] ' . $exception->getMessage());
    carePlanResumeJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
