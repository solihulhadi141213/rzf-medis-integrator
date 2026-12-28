<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan data referensi denominator berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!denominatorHasAccess('Delete Medication Denominator')) {
    denominatorJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id = filter_var($_POST['medicationDenominatorId'] ?? '', FILTER_VALIDATE_INT);

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    denominatorJson(['status' => 'error', 'message' => 'ID referensi denominator tidak valid.']);
}

// ---------- Proses Database ----------
try {
    $existing = denominatorGetRecord((int) $id);
    if (!$existing) {
        denominatorJson(['status' => 'error', 'message' => 'Data referensi denominator tidak ditemukan.']);
    }

    $stmt = $Conn->prepare('DELETE FROM medication_denominator WHERE medicationDenominatorId = :id');
    $stmt->execute([':id' => (int) $id]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Medication Denominator');
    denominatorJson(['status' => 'success', 'message' => 'Referensi denominator berhasil dihapus.']);
} catch (Throwable $exception) {
    error_log('[Denominator delete] ' . $exception->getMessage());
    denominatorJson(['status' => 'error', 'message' => 'Gagal menghapus data referensi denominator.']);
}
