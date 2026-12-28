<?php
/**
 * ProsesHapusPerformer.php
 * Menghapus satu performer dari kunjungan (hard delete).
 * DPJP (ATND) tidak dapat dihapus bila kunjungan sudah terkirim ke SATUSEHAT (memiliki satuSehatCode),
 * karena resource Encounter di SATUSEHAT mewajibkan participant DPJP.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Update Encounter')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    patientJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
encounterRequireCsrf();

try {
    $encounterId = encounterOptionalId('encounterId', 'visit');
    $performerId = encounterOptionalId('encounterPerformerId', 'performer');
} catch (InvalidArgumentException $exception) {
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}
if ($encounterId === null || $performerId === null) {
    patientJson(['status' => 'error', 'message' => 'Invalid performer.'], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    $stmt = $Conn->prepare(
        'SELECT ep.performerType, e.satuSehatCode
         FROM encounter_performer AS ep
         INNER JOIN encounter AS e ON e.encounterId = ep.encounterId
         WHERE ep.encounterPerformerId = :id AND ep.encounterId = :encounterId
         FOR UPDATE'
    );
    $stmt->execute([':id' => $performerId, ':encounterId' => $encounterId]);
    $performer = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$performer) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'Performer was not found.'], 404);
    }
    if ($performer['performerType'] === 'ATND' && (string)($performer['satuSehatCode'] ?? '') !== '') {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'The attending practitioner (DPJP) cannot be deleted because the visit has already been sent to SATUSEHAT. Edit the DPJP instead.'], 409);
    }

    $Conn->prepare('DELETE FROM encounter_performer WHERE encounterPerformerId = :id AND encounterId = :encounterId')
        ->execute([':id' => $performerId, ':encounterId' => $encounterId]);
    $Conn->prepare('UPDATE encounter SET updateAt = :updateAt, updateBy = :updateBy WHERE encounterId = :id')
        ->execute([':updateAt' => gmdate('Y-m-d H:i:s'), ':updateBy' => (int)$SessionIdAkses, ':id' => $encounterId]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Encounter');
    patientJson(['status' => 'success', 'message' => 'Performer was deleted successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Encounter performer delete] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to delete the performer.'], 500);
}
