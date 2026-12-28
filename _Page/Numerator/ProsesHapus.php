<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan data referensi numerator berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!numeratorHasAccess('Delete Medication Numerator')) {
    numeratorJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id = filter_var($_POST['medicationNumeratorId'] ?? '', FILTER_VALIDATE_INT);

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    numeratorJson(['status' => 'error', 'message' => 'ID referensi numerator tidak valid.']);
}

// ---------- Proses Database ----------
try {
    $existing = numeratorGetRecord((int) $id);
    if (!$existing) {
        numeratorJson(['status' => 'error', 'message' => 'Data referensi numerator tidak ditemukan.']);
    }

    $stmt = $Conn->prepare('DELETE FROM medication_numerator WHERE medicationNumeratorId = :id');
    $stmt->execute([':id' => (int) $id]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Medication Numerator');
    numeratorJson(['status' => 'success', 'message' => 'Referensi numerator berhasil dihapus.']);
} catch (Throwable $exception) {
    error_log('[Numerator delete] ' . $exception->getMessage());
    numeratorJson(['status' => 'error', 'message' => 'Gagal menghapus data referensi numerator.']);
}
