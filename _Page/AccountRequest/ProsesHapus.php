<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan data permintaan akses pengguna (hanya jika belum diterima).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!accountRequestHasAccess('Delete Account')) {
    accountRequestJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id = filter_var($_POST['id_account_request'] ?? '', FILTER_VALIDATE_INT);

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    accountRequestJson(['status' => 'error', 'message' => 'ID permintaan akses tidak valid.']);
}

// ---------- Proses Database ----------
try {
    $existing = accountRequestGetRecord((int) $id);
    if (!$existing) {
        accountRequestJson(['status' => 'error', 'message' => 'Data permintaan akses tidak ditemukan.']);
    }

    if (($existing['status'] ?? '') === 'Diterima') {
        accountRequestJson(['status' => 'error', 'message' => 'Permintaan akses yang sudah diterima tidak dapat dihapus.']);
    }

    $stmt = $Conn->prepare('DELETE FROM account_request WHERE id_account_request = :id');
    $stmt->execute([':id' => (int) $id]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Account');
    accountRequestJson(['status' => 'success', 'message' => 'Data permintaan akses berhasil dihapus.']);
} catch (Throwable $exception) {
    error_log('[AccountRequest delete] ' . $exception->getMessage());
    accountRequestJson(['status' => 'error', 'message' => 'Gagal menghapus data permintaan akses.']);
}
