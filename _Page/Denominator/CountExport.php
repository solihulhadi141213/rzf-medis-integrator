<?php
/**
 * CountExport.php
 * Mengembalikan jumlah total baris data referensi denominator terbaru untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!denominatorHasAccess('List Medication Denominator')) {
    denominatorJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM medication_denominator')->fetchColumn();
    denominatorJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Denominator count export] ' . $exception->getMessage());
    denominatorJson(['status' => 'error', 'message' => 'Gagal menghitung total data.']);
}
