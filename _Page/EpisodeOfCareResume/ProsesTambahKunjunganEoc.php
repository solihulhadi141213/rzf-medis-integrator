<?php
/**
 * ProsesTambahKunjunganEoc.php
 * Mengikat kunjungan ke episode of care (`encounter.episodeOfCareId`): pasien sama, belum terikat EOC,
 * tanggal dalam periode EOC, dan EOC tidak berstatus cancelled/entered-in-error (K13).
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
if ($episodeOfCareId < 1) {
    eocResumeJson(['status' => 'error', 'message' => 'The episode of care ID is invalid.'], 422);
}
if ($encounterId < 1) {
    eocResumeJson(['status' => 'error', 'message' => 'Select a visit to add.'], 422);
}

// ---------- Proses Database ----------
$lockName = '';
try {
    $patientStmt = $Conn->prepare('SELECT patientId FROM episode_of_care WHERE episodeOfCareId = :id LIMIT 1');
    $patientStmt->execute([':id' => $episodeOfCareId]);
    $patientId = (int) $patientStmt->fetchColumn();
    if ($patientId < 1) {
        eocResumeJson(['status' => 'error', 'message' => 'The episode of care was not found.'], 404);
    }
    $lockName = 'eoc_resume_patient_' . $patientId;
    if (!eocResumeAcquireLock($lockName)) {
        eocResumeJson(['status' => 'error', 'message' => 'Another change for this patient is being saved. Try again shortly.'], 409);
    }

    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT * FROM episode_of_care WHERE episodeOfCareId = :id FOR UPDATE');
    $lock->execute([':id' => $episodeOfCareId]);
    $episode = $lock->fetch(PDO::FETCH_ASSOC);
    $Conn->prepare('SELECT encounterId FROM encounter WHERE encounterId = :id FOR UPDATE')->execute([':id' => $encounterId]);
    $error = $episode ? eocResumeLinkError($episode, $encounterId) : 'The episode of care was not found.';
    if ($error !== '') {
        $Conn->rollBack();
        eocResumeReleaseLock($lockName);
        eocResumeJson(['status' => 'error', 'message' => $error], 422);
    }
    $Conn->prepare('UPDATE encounter SET episodeOfCareId = :episodeId WHERE encounterId = :encounterId')
        ->execute([':episodeId' => $episodeOfCareId, ':encounterId' => $encounterId]);
    $Conn->commit();
    eocResumeReleaseLock($lockName);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Episode Of Care');
    eocResumeJson(['status' => 'success', 'message' => 'Visit added to the episode of care.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    if ($lockName !== '') {
        eocResumeReleaseLock($lockName);
    }
    error_log('[EOC Resume link] ' . $exception->getMessage());
    eocResumeJson(['status' => 'error', 'message' => 'The visit could not be added.'], 500);
}
