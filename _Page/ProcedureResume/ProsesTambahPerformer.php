<?php
/**
 * ProsesTambahPerformer.php
 * Menambahkan satu performer pada tindakan (nakes yang sama tidak boleh tercatat dua kali).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Add Performer')) {
    procedureResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
procedureResumeRequireCsrf();

// ---------- Ambil Input ----------
$procedureId = procedureResumePostId('procedureId');
if ($procedureId < 1) {
    procedureResumeJson(['status' => 'error', 'message' => 'The procedure ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();
    // Kunci tindakan agar dua penambahan bersamaan tidak sama-sama lolos cek nakes ganda
    $lock = $Conn->prepare('SELECT procedureId FROM procedure_encounter WHERE procedureId = :id FOR UPDATE');
    $lock->execute([':id' => $procedureId]);
    if (!$lock->fetchColumn()) {
        $Conn->rollBack();
        procedureResumeJson(['status' => 'error', 'message' => 'The procedure was not found.'], 404);
    }
    try {
        $performer = procedureResumeValidatePerformer(
            procedureResumeInput('performerType'),
            procedureResumePostId('medicalPersonelId'),
            procedureResumeInput('performerNote'),
            'Performer'
        );
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        procedureResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }
    $used = $Conn->prepare('SELECT 1 FROM procedure_performer WHERE procedureId = :procedureId AND medicalPersonelId = :personelId LIMIT 1');
    $used->execute([':procedureId' => $procedureId, ':personelId' => $performer['medicalPersonelId']]);
    if ($used->fetchColumn()) {
        $Conn->rollBack();
        procedureResumeJson(['status' => 'error', 'message' => $performer['performerName'] . ' is already listed as a performer of this procedure.'], 409);
    }
    procedureResumeInsertPerformer($procedureId, $performer);
    procedureResumeTouch($procedureId);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Add Performer');
    procedureResumeJson(['status' => 'success', 'message' => 'Performer added successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Procedure Resume performer add] ' . $exception->getMessage());
    procedureResumeJson(['status' => 'error', 'message' => 'The performer could not be saved.'], 500);
}
