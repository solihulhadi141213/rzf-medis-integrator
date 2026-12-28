<?php
/**
 * ProsesHapusImunisasiReference.php
 * Hapus (Soft): status = 0 dan mencatat UpdateAt/UpdateBy.
 * Hapus (Hard): DELETE record; ditolak bila sudah dipakai data imunisasi pasien (K7).
 * Kedua mode memakai izin Hapus Imunisasi Reference (K1).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiReferenceHasAccess('Hapus Imunisasi Reference')) {
    imunisasiReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
imunisasiReferenceRequireCsrf();

// ---------- Ambil Input ----------
$id = imunisasiReferencePostId('id_imunisasi_referensi');
$mode = imunisasiReferenceInput('mode');
if ($id < 1) {
    imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference ID is invalid.'], 422);
}
if (!in_array($mode, ['soft', 'hard'], true)) {
    imunisasiReferenceJson(['status' => 'error', 'message' => 'The delete mode is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $existing = imunisasiReferenceGetRecord($id, true);
    if (!$existing) {
        $Conn->rollBack();
        imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference was not found.'], 404);
    }

    if ($mode === 'soft') {
        if ((int) $existing['status'] !== 1) {
            $Conn->rollBack();
            imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference is already deleted.'], 409);
        }
        $stmt = $Conn->prepare('UPDATE imunisasi_referensi SET status = 0, UpdateAt = :updateAt, UpdateBy = :updateBy WHERE id_imunisasi_referensi = :id');
        $stmt->execute([':updateAt' => gmdate('Y-m-d H:i:s'), ':updateBy' => imunisasiReferenceAccountId(), ':id' => $id]);
        $Conn->commit();
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Hapus Imunisasi Reference');
        imunisasiReferenceJson(['status' => 'success', 'message' => 'Referensi imunisasi berhasil dihapus (soft).']);
    }

    $usage = imunisasiReferenceUsageCount($id, (string) $existing['nama_vaksin']);
    if ($usage > 0) {
        $Conn->rollBack();
        imunisasiReferenceJson([
            'status'  => 'error',
            'message' => 'The immunization reference is used by ' . $usage . ' patient immunization record(s) and cannot be permanently deleted. Use soft delete instead.',
        ], 409);
    }
    $stmt = $Conn->prepare('DELETE FROM imunisasi_referensi WHERE id_imunisasi_referensi = :id');
    $stmt->execute([':id' => $id]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Hapus Imunisasi Reference');
    imunisasiReferenceJson(['status' => 'success', 'message' => 'Referensi imunisasi berhasil dihapus permanen.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    if ($exception instanceof PDOException && (string) $exception->getCode() === '23000') {
        imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference is still used by other data and cannot be permanently deleted.'], 409);
    }
    error_log('[ImunisasiReference delete] ' . $exception->getMessage());
    imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference could not be deleted.'], 500);
}
