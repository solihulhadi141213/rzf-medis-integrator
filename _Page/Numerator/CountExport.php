<?php
/**
 * CountExport.php
 * Mengembalikan jumlah total baris data referensi numerator terbaru untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!numeratorHasAccess('List Medication Numerator')) {
    numeratorJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM medication_numerator')->fetchColumn();
    numeratorJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Numerator count export] ' . $exception->getMessage());
    numeratorJson(['status' => 'error', 'message' => 'Gagal menghitung total data.']);
}
