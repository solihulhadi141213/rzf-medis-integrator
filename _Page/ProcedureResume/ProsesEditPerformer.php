<?php
/**
 * ProsesEditPerformer.php
 * Mengubah satu performer pada tindakan. Data nakes (nama, NIK, ID Practitioner) disalin ulang dari
 * medical_personel; nakes lama tetap diterima walau statusnya kini Dihapus.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Update Performer')) {
    procedureResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
procedureResumeRequireCsrf();

// ---------- Ambil Input ----------
$procedureId = procedureResumePostId('procedureId');
$performerId = procedureResumePostId('procedurePerformerId');
if ($procedureId < 1 || $performerId < 1) {
    procedureResumeJson(['status' => 'error', 'message' => 'The performer ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT procedureId FROM procedure_encounter WHERE procedureId = :id FOR UPDATE');
    $lock->execute([':id' => $procedureId]);
    $existing = false;
    if ($lock->fetchColumn()) {
        $existingStmt = $Conn->prepare('SELECT * FROM procedure_performer WHERE procedurePerformerId = :id AND procedureId = :procedureId FOR UPDATE');
        $existingStmt->execute([':id' => $performerId, ':procedureId' => $procedureId]);
        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$existing) {
        $Conn->rollBack();
        procedureResumeJson(['status' => 'error', 'message' => 'The performer was not found.'], 404);
    }
    try {
        $performer = procedureResumeValidatePerformer(
            procedureResumeInput('performerType'),
            procedureResumePostId('medicalPersonelId'),
            procedureResumeInput('performerNote'),
            'Performer',
            (int) ($existing['medicalPersonelId'] ?? 0)
        );
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        procedureResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }
    $used = $Conn->prepare(
        'SELECT 1 FROM procedure_performer
         WHERE procedureId = :procedureId AND medicalPersonelId = :personelId AND procedurePerformerId <> :id LIMIT 1'
    );
    $used->execute([':procedureId' => $procedureId, ':personelId' => $performer['medicalPersonelId'], ':id' => $performerId]);
    if ($used->fetchColumn()) {
        $Conn->rollBack();
        procedureResumeJson(['status' => 'error', 'message' => $performer['performerName'] . ' is already listed as a performer of this procedure.'], 409);
    }
    $Conn->prepare(
        'UPDATE procedure_performer SET medicalPersonelId = :medicalPersonelId, performerType = :performerType, id_practitioner = :id_practitioner,
                performerNik = :performerNik, performerName = :performerName, performerNote = :performerNote
         WHERE procedurePerformerId = :id'
    )->execute([
        ':medicalPersonelId' => $performer['medicalPersonelId'],
        ':performerType'     => $performer['performerType'],
        ':id_practitioner'   => $performer['id_practitioner'],
        ':performerNik'      => $performer['performerNik'],
        ':performerName'     => $performer['performerName'],
        ':performerNote'     => $performer['performerNote'],
        ':id'                => $performerId,
    ]);
    procedureResumeTouch($procedureId);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Performer');
    procedureResumeJson(['status' => 'success', 'message' => 'Performer updated successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Procedure Resume performer update] ' . $exception->getMessage());
    procedureResumeJson(['status' => 'error', 'message' => 'The performer could not be updated.'], 500);
}
