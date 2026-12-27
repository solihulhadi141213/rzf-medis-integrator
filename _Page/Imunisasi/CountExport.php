<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel imunisasi untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiHasAccess('Export Imunisasi')) {
    imunisasiJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM imunisasi')->fetchColumn();
    imunisasiJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Imunisasi count export] ' . $exception->getMessage());
    imunisasiJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
