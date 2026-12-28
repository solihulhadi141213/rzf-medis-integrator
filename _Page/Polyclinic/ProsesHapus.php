<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan data referensi Poliklinik berdasarkan ID (hanya data lokal).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!polyclinicHasAccess('Delete Polyclinic')) {
    polyclinicJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil dan Validasi ID ----------
$id = filter_var($_POST['id_polyclinic'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    polyclinicJson(['status' => 'error', 'message' => 'ID poliklinik tidak valid.']);
}

// ---------- Proses Penghapusan ----------
try {
    $stmt = $Conn->prepare('DELETE FROM polyclinic WHERE polyclinicId = :id');
    $stmt->execute([':id' => (int)$id]);

    if ($stmt->rowCount() < 1) {
        polyclinicJson(['status' => 'error', 'message' => 'Data poliklinik tidak ditemukan.']);
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Polyclinic');
    polyclinicJson(['status' => 'success', 'message' => 'Referensi poliklinik berhasil dihapus.']);
} catch (PDOException $exception) {
    error_log('[Polyclinic delete] ' . $exception->getMessage());

    $message = $exception->getCode() === '23000'
        ? 'Poliklinik ini sudah digunakan pada data lain sehingga tidak dapat dihapus.'
        : 'Gagal menghapus data poliklinik.';

    polyclinicJson(['status' => 'error', 'message' => $message]);
}
