<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan data referensi Unit/Satuan berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!unitHasAccess('Delete Unit Reference')) {
    unitJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil dan Validasi ID ----------
$id = filter_var($_POST['id_unit'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    unitJson(['status' => 'error', 'message' => 'ID unit/satuan tidak valid.']);
}

// ---------- Proses Penghapusan ----------
try {
    $stmt = $Conn->prepare('DELETE FROM unit_reference WHERE unitReferenceId = :id');
    $stmt->execute([':id' => (int)$id]);

    if ($stmt->rowCount() < 1) {
        unitJson(['status' => 'error', 'message' => 'Data unit/satuan tidak ditemukan.']);
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Unit Reference');
    unitJson(['status' => 'success', 'message' => 'Referensi unit/satuan berhasil dihapus.']);
} catch (PDOException $exception) {
    error_log('[Unit delete] ' . $exception->getMessage());

    $message = $exception->getCode() === '23000'
        ? 'Unit/satuan ini sudah digunakan pada data lain sehingga tidak dapat dihapus.'
        : 'Gagal menghapus data unit/satuan.';

    unitJson(['status' => 'error', 'message' => $message]);
}
