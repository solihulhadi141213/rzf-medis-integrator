<?php
/**
 * JumlahData.php
 * Mengambil jumlah seluruh baris tabel patient untuk modal ekspor.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Export Patient')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Proses Database ----------
try {
    $total = (int)$Conn->query('SELECT COUNT(*) FROM patient')->fetchColumn();
    patientJson(['status' => 'success', 'total' => $total]);
} catch (Throwable $exception) {
    error_log('[Patient count] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to load the patient count.'], 500);
}
