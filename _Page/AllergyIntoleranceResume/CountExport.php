<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel allergy untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergyHasAccess('List Allergy')) {
    allergyJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM allergy')->fetchColumn();
    allergyJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Allergy count export] ' . $exception->getMessage());
    allergyJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
