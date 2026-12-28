<?php
/**
 * ProsesHapusCarePlanReference.php
 * Hapus permanen referensi rencana perawatan dari database lokal (tanpa proses SATUSEHAT, K1).
 * Data care_plan yang memakainya tetap ada: FK careplan_to_reference bernilai ON DELETE SET NULL (K2).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanReferenceHasAccess('Delete Care Plan Reference')) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
carePlanReferenceRequireCsrf();

// ---------- Ambil Input ----------
$id = carePlanReferencePostId('CarePlanReferenceId');
if ($id < 1) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'The care plan reference ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    if (!carePlanReferenceGetRecord($id, true)) {
        $Conn->rollBack();
        carePlanReferenceJson(['status' => 'error', 'message' => 'The care plan reference was not found.'], 404);
    }
    $stmt = $Conn->prepare('DELETE FROM care_plan_reference WHERE CarePlanReferenceId = :id');
    $stmt->execute([':id' => $id]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Care Plan Reference');
    carePlanReferenceJson(['status' => 'success', 'message' => 'Referensi rencana perawatan berhasil dihapus.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[CarePlanReference delete] ' . $exception->getMessage());
    carePlanReferenceJson(['status' => 'error', 'message' => 'The care plan reference could not be deleted.'], 500);
}
