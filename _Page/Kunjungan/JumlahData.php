<?php
/**
 * JumlahData.php
 * Jumlah seluruh baris tabel `encounter` untuk modal ekspor.
 * Sementara tanpa validasi izin akses khusus; pengguna cukup sudah login.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterIsLoggedIn()) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Proses Database ----------
try {
    $total = (int)$Conn->query('SELECT COUNT(*) FROM encounter')->fetchColumn();
    patientJson(['status' => 'success', 'total' => $total]);
} catch (Throwable $exception) {
    error_log('[Encounter count] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to load the visit count.'], 500);
}
