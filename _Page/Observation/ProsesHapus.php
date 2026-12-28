<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan referensi pemeriksaan:
 * - status Active  : soft delete (status menjadi 0 / Deleted), data turunan tidak tersentuh.
 * - status Deleted : hapus permanen beserta kelompok usia, coded, range, dan hasil pemeriksaan pasien
 *                    yang memakainya (FK observation_result memakai ON DELETE CASCADE).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Delete Observation Reference')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationRequireCsrf();

// ---------- Ambil Input ----------
$id   = observationPostId('observationReferenceId');
$mode = observationInput('mode');
if ($id < 1 || !in_array($mode, ['soft', 'hard'], true)) {
    observationJson(['status' => 'error', 'message' => 'The delete request is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    $lock = $Conn->prepare('SELECT status FROM observation_reference WHERE observationReferenceId = :id FOR UPDATE');
    $lock->execute([':id' => $id]);
    $status = $lock->fetchColumn();
    if ($status === false) {
        $Conn->rollBack();
        observationJson(['status' => 'error', 'message' => 'The observation reference was not found.'], 404);
    }

    // Mode harus sesuai status saat ini (mencegah hapus permanen tanpa sengaja)
    $expectedMode = (int) $status === 1 ? 'soft' : 'hard';
    if ($mode !== $expectedMode) {
        $Conn->rollBack();
        observationJson(['status' => 'error', 'message' => 'The data status has changed. Reload the table and try again.'], 409);
    }

    if ($mode === 'soft') {
        $Conn->prepare(
            'UPDATE observation_reference SET status = 0, updateAt = :updateAt, updateBy = :updateBy WHERE observationReferenceId = :id'
        )->execute([':updateAt' => gmdate('Y-m-d H:i:s'), ':updateBy' => observationAccountId(), ':id' => $id]);
        $Conn->commit();
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Observation Reference');
        observationJson(['status' => 'success', 'message' => 'Observation reference deleted (status changed to Deleted).']);
    }

    // Kelompok usia, coded, range, dan hasil pemeriksaan pasien (observation_result) ikut terhapus melalui FK ON DELETE CASCADE
    $Conn->prepare('DELETE FROM observation_reference WHERE observationReferenceId = :id')->execute([':id' => $id]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Observation Reference');
    observationJson(['status' => 'success', 'message' => 'Observation reference deleted permanently.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Observation delete] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation reference could not be deleted.'], 500);
}
