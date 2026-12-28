<?php
/**
 * ProsesHapus.php
 * Menghapus kode fitur hanya jika tidak memiliki referensi izin.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
featureRequireAccess('Delete Kode Fitur');
featureRequireCsrf();

// ---------- Validasi identitas data ----------
$id = filter_var(featurePost('id_service_feature', 20), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    featureJson(['status' => 'error', 'message' => 'The feature code ID is invalid.'], 422);
}

// ---------- Periksa referensi dan hapus data ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare(
        'SELECT id_service_feature FROM service_feature WHERE id_service_feature = :id FOR UPDATE'
    );
    $lock->execute([':id' => (int) $id]);

    if (!$lock->fetchColumn()) {
        $Conn->rollBack();
        featureJson(['status' => 'error', 'message' => 'The feature code was not found.'], 404);
    }

    $counts = featureGetReferenceCounts((int) $id);
    if ($counts['level_count'] > 0 || $counts['account_count'] > 0) {
        $Conn->rollBack();
        featureJson([
            'status' => 'error',
            'message' => 'The feature code is still assigned and cannot be deleted.',
            'data' => ['reference_counts' => $counts],
        ], 409);
    }

    // Cek ulang sesaat sebelum delete untuk memastikan tidak ada referensi baru.
    $counts = featureGetReferenceCounts((int) $id);
    if ($counts['level_count'] > 0 || $counts['account_count'] > 0) {
        $Conn->rollBack();
        featureJson([
            'status' => 'error',
            'message' => 'The feature code is still assigned and cannot be deleted.',
            'data' => ['reference_counts' => $counts],
        ], 409);
    }

    $delete = $Conn->prepare('DELETE FROM service_feature WHERE id_service_feature = :id');
    $delete->execute([':id' => (int) $id]);
    if ($delete->rowCount() !== 1) {
        $Conn->rollBack();
        featureJson(['status' => 'error', 'message' => 'The feature code could not be deleted.'], 409);
    }

    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Kode Fitur');
    featureJson(['status' => 'success', 'message' => 'The feature code was deleted successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }

    error_log('[Feature code delete] ' . $exception->getMessage());
    featureJson(['status' => 'error', 'message' => 'The feature code could not be deleted.'], 500);
}
