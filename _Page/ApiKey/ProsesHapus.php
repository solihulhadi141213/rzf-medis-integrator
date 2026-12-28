<?php
// Menghapus API Key dan token yang masih terkait di dalam transaksi.
require_once __DIR__ . '/Common.php';
apiKeyRequireAccess('Delete Credential');
apiKeyRequireCsrf();
$id = filter_var(apiKeyPost('id_api_key', 20), FILTER_VALIDATE_INT);
if (!$id || $id < 1) apiKeyJson(['status' => 'error', 'message' => 'The API key ID is invalid.']);
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT id_api_key FROM api_key WHERE id_api_key = :id FOR UPDATE');
    $lock->execute([':id' => (int) $id]);
    if (!$lock->fetchColumn()) {
        $Conn->rollBack();
        apiKeyJson(['status' => 'error', 'message' => 'The API key was not found.']);
    }
    $tokens = $Conn->prepare('DELETE FROM api_token WHERE id_api_key = :id');
    $tokens->execute([':id' => (int) $id]);
    $delete = $Conn->prepare('DELETE FROM api_key WHERE id_api_key = :id');
    $delete->execute([':id' => (int) $id]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Credential');
    apiKeyJson(['status' => 'success', 'message' => 'API key deleted successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) $Conn->rollBack();
    error_log('[API Key delete] ' . $exception->getMessage());
    apiKeyJson(['status' => 'error', 'message' => 'The API key could not be deleted.']);
}
?>
