<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel general_consent untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('List General Consent Resume')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM general_consent')->fetchColumn();
    patientJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[General Consent count export] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
