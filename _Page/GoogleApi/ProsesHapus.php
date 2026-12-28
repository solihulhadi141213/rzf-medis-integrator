<?php
// Menghapus satu konfigurasi Google API menggunakan ID tervalidasi.
require_once __DIR__ . '/Common.php';
googleApiRequireAccess();
googleApiRequireCsrf();
$id = filter_var(googleApiPost('id_setting_google', 20), FILTER_VALIDATE_INT);
if (!$id || $id < 1) googleApiJson(['status' => 'error', 'message' => 'The Google API setting ID is invalid.']);
try {
    $stmt = $Conn->prepare('DELETE FROM setting_google WHERE id_setting_google = :id');
    $stmt->execute([':id' => (int) $id]);
    if ($stmt->rowCount() < 1) googleApiJson(['status' => 'error', 'message' => 'The Google API setting was not found.']);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Google API');
    googleApiJson(['status' => 'success', 'message' => 'Google API setting deleted successfully.']);
} catch (Throwable $exception) {
    error_log('[Google API delete] ' . $exception->getMessage());
    googleApiJson(['status' => 'error', 'message' => 'The Google API setting could not be deleted.']);
}
?>
