<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan data master supplier berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!supplierHasAccess('Delete Supplier')) {
    supplierJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil dan Validasi ID ----------
$id = filter_var($_POST['id_supplier'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    supplierJson(['status' => 'error', 'message' => 'ID supplier tidak valid.']);
}

// ---------- Proses Penghapusan ----------
try {
    $stmt = $Conn->prepare('DELETE FROM supplier WHERE id_supplier = :id');
    $stmt->execute([':id' => (int)$id]);

    if ($stmt->rowCount() < 1) {
        supplierJson(['status' => 'error', 'message' => 'Data supplier tidak ditemukan.']);
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Supplier');
    supplierJson(['status' => 'success', 'message' => 'Master supplier berhasil dihapus.']);
} catch (Throwable $exception) {
    error_log('[Supplier delete] ' . $exception->getMessage());

    $message = $exception instanceof PDOException && $exception->getCode() === '23000'
        ? 'Supplier ini sudah digunakan pada data lain sehingga tidak dapat dihapus.'
        : 'Gagal menghapus data supplier.';

    supplierJson(['status' => 'error', 'message' => $message]);
}
