<?php
/**
 * CountExport.php
 * Jumlah seluruh baris tabel imunisasi_referensi (Active dan Deleted) untuk modal Export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiReferenceHasAccess('Export Imunisasi Reference')) {
    imunisasiReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Hitung ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM imunisasi_referensi')->fetchColumn();
    imunisasiReferenceJson(['status' => 'success', 'total' => $total]);
} catch (Throwable $exception) {
    error_log('[ImunisasiReference count export] ' . $exception->getMessage());
    imunisasiReferenceJson(['status' => 'error', 'message' => 'The number of rows could not be counted.'], 500);
}
