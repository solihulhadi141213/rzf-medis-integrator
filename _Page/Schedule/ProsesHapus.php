<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan jadwal dokter berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!scheduleHasAccess('Delete Schedule')) {
    scheduleJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

$id = filter_var($_POST['id_schedule'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    scheduleJson(['status' => 'error', 'message' => 'ID jadwal tidak valid.']);
}

// ---------- Proses Penghapusan ----------
try {
    $stmt = $Conn->prepare('DELETE FROM schedule WHERE scheduleId = :id');
    $stmt->execute([':id' => (int)$id]);

    if ($stmt->rowCount() < 1) {
        scheduleJson(['status' => 'error', 'message' => 'Data jadwal tidak ditemukan.']);
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Schedule');
    scheduleJson(['status' => 'success', 'message' => 'Jadwal dokter berhasil dihapus.']);
} catch (PDOException $exception) {
    error_log('[Schedule delete] ' . $exception->getMessage());

    $message = $exception->getCode() === '23000'
        ? 'Jadwal ini sudah digunakan pada data lain sehingga tidak dapat dihapus.'
        : 'Gagal menghapus jadwal dokter.';

    scheduleJson(['status' => 'error', 'message' => $message]);
}
