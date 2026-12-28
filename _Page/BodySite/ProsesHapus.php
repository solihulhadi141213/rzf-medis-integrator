<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan data referensi body site berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!bodySiteHasAccess('Delete Body Site')) {
    bodySiteJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil dan Validasi ID ----------
$id = filter_var($_POST['id_body_site'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    bodySiteJson(['status' => 'error', 'message' => 'ID body site tidak valid.']);
}

// ---------- Proses Penghapusan ----------
try {
    $stmt = $Conn->prepare('DELETE FROM body_site WHERE id_body_site = :id');
    $stmt->execute([':id' => (int)$id]);

    if ($stmt->rowCount() < 1) {
        bodySiteJson(['status' => 'error', 'message' => 'Data body site tidak ditemukan.']);
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Body Site');
    bodySiteJson(['status' => 'success', 'message' => 'Referensi body site berhasil dihapus.']);
} catch (PDOException $exception) {
    error_log('[BodySite delete] ' . $exception->getMessage());

    $message = $exception->getCode() === '23000'
        ? 'Body site ini sudah digunakan pada data lain sehingga tidak dapat dihapus.'
        : 'Gagal menghapus data body site.';

    bodySiteJson(['status' => 'error', 'message' => $message]);
}
