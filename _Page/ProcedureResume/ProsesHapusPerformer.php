<?php
/**
 * ProsesHapusPerformer.php
 * Menghapus satu performer dari tindakan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Delete Performer')) {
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
    $delete = $Conn->prepare('DELETE FROM procedure_performer WHERE procedurePerformerId = :id AND procedureId = :procedureId');
    $delete->execute([':id' => $performerId, ':procedureId' => $procedureId]);
    if ($delete->rowCount() < 1) {
        $Conn->rollBack();
        procedureResumeJson(['status' => 'error', 'message' => 'The performer was not found.'], 404);
    }
    procedureResumeTouch($procedureId);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Performer');
    procedureResumeJson(['status' => 'success', 'message' => 'Performer deleted successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Procedure Resume performer delete] ' . $exception->getMessage());
    procedureResumeJson(['status' => 'error', 'message' => 'The performer could not be deleted.'], 500);
}
