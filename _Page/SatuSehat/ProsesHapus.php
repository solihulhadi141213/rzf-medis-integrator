<?php
// Menghapus kredensial berdasarkan ID tervalidasi.
require_once __DIR__ . '/Common.php';
satuSehatRequireAccess('Delete Credential Satusehat');
satuSehatRequireCsrf();
$id = filter_var(satuSehatPostString('credentialId'), FILTER_VALIDATE_INT);
if (!$id || $id < 1) satuSehatJson(['status' => 'error', 'message' => 'The credential ID is invalid.']);
try {
    $stmt = $Conn->prepare('DELETE FROM satusehat WHERE credentialId = :id');
    $stmt->execute([':id' => (int) $id]);
    if ($stmt->rowCount() < 1) satuSehatJson(['status' => 'error', 'message' => 'The credential was not found.']);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Credential Satusehat');
    satuSehatJson(['status' => 'success', 'message' => 'Credential deleted successfully.']);
} catch (Throwable $exception) {
    error_log('[SATUSEHAT credential delete] ' . $exception->getMessage());
    satuSehatJson(['status' => 'error', 'message' => 'The credential could not be deleted.']);
}
?>
