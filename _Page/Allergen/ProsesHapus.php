<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan data referensi alergen berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergenHasAccess('Delete Allergen')) {
    allergenJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil dan Validasi ID ----------
$id = filter_var($_POST['id_alergi_alergen'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    allergenJson(['status' => 'error', 'message' => 'ID alergen tidak valid.']);
}

// ---------- Proses Penghapusan ----------
try {
    $stmt = $Conn->prepare('DELETE FROM allergen WHERE AllergenId = :id');
    $stmt->execute([':id' => (int)$id]);

    if ($stmt->rowCount() < 1) {
        allergenJson(['status' => 'error', 'message' => 'Data alergen tidak ditemukan.']);
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Allergen');
    allergenJson(['status' => 'success', 'message' => 'Referensi alergen berhasil dihapus.']);
} catch (PDOException $exception) {
    error_log('[Allergen delete] ' . $exception->getMessage());

    $message = $exception->getCode() === '23000'
        ? 'Alergen ini sudah digunakan pada riwayat pasien sehingga tidak dapat dihapus.'
        : 'Gagal menghapus data alergen.';

    allergenJson(['status' => 'error', 'message' => $message]);
}
