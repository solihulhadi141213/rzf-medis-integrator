<?php
/**
 * ProsesPulihkanImunisasiReference.php
 * Mengembalikan referensi berstatus Deleted menjadi Active (K2, izin Edit Imunisasi Reference).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiReferenceHasAccess('Edit Imunisasi Reference')) {
    imunisasiReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
imunisasiReferenceRequireCsrf();

// ---------- Ambil Input ----------
$id = imunisasiReferencePostId('id_imunisasi_referensi');
if ($id < 1) {
    imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $existing = imunisasiReferenceGetRecord($id, true);
    if (!$existing) {
        $Conn->rollBack();
        imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference was not found.'], 404);
    }
    if ((int) $existing['status'] === 1) {
        $Conn->rollBack();
        imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference is already active.'], 409);
    }
    $stmt = $Conn->prepare('UPDATE imunisasi_referensi SET status = 1, UpdateAt = :updateAt, UpdateBy = :updateBy WHERE id_imunisasi_referensi = :id');
    $stmt->execute([':updateAt' => gmdate('Y-m-d H:i:s'), ':updateBy' => imunisasiReferenceAccountId(), ':id' => $id]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Imunisasi Reference');
    imunisasiReferenceJson(['status' => 'success', 'message' => 'Referensi imunisasi berhasil dipulihkan.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[ImunisasiReference restore] ' . $exception->getMessage());
    imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference could not be restored.'], 500);
}
