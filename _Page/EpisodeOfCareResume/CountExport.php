<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel episode_of_care untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!eocResumeHasAccess('Export Episode Of Care')) {
    eocResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM episode_of_care')->fetchColumn();
    eocResumeJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[EOC Resume count export] ' . $exception->getMessage());
    eocResumeJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
