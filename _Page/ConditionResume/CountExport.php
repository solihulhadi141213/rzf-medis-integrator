<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel diagnosis untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('Export Condition')) {
    conditionJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM diagnosis')->fetchColumn();
    conditionJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Condition Resume count export] ' . $exception->getMessage());
    conditionJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
