<?php
/**
 * ProsesLepasKunjunganEoc.php
 * Melepas hubungan kunjungan dengan episode of care (`encounter.episodeOfCareId` = NULL).
 * Kunjungan awal yang menjadi dasar episode of care tidak dapat dilepas.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!eocResumeHasAccess('Update Episode Of Care')) {
    eocResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
eocResumeRequireCsrf();

// ---------- Ambil Input ----------
$episodeOfCareId = eocResumePostId('episodeOfCareId');
$encounterId = eocResumePostId('encounterId');
if ($episodeOfCareId < 1 || $encounterId < 1) {
    eocResumeJson(['status' => 'error', 'message' => 'The episode of care or visit ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT encounterId FROM episode_of_care WHERE episodeOfCareId = :id FOR UPDATE');
    $lock->execute([':id' => $episodeOfCareId]);
    $baseEncounterId = $lock->fetchColumn();
    if ($baseEncounterId === false) {
        $Conn->rollBack();
        eocResumeJson(['status' => 'error', 'message' => 'The episode of care was not found.'], 404);
    }
    if ((int) $baseEncounterId === $encounterId) {
        $Conn->rollBack();
        eocResumeJson(['status' => 'error', 'message' => 'The initial visit of an episode of care cannot be removed.'], 422);
    }
    $stmt = $Conn->prepare('UPDATE encounter SET episodeOfCareId = NULL WHERE encounterId = :encounterId AND episodeOfCareId = :episodeId');
    $stmt->execute([':encounterId' => $encounterId, ':episodeId' => $episodeOfCareId]);
    if ($stmt->rowCount() < 1) {
        $Conn->rollBack();
        eocResumeJson(['status' => 'error', 'message' => 'The visit is not linked to this episode of care.'], 404);
    }
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Episode Of Care');
    eocResumeJson(['status' => 'success', 'message' => 'Visit removed from the episode of care.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[EOC Resume unlink] ' . $exception->getMessage());
    eocResumeJson(['status' => 'error', 'message' => 'The visit could not be removed.'], 500);
}
