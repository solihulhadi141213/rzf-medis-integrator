<?php
// Mengirim detail konfigurasi tanpa mengirimkan nilai rahasia ke browser.
require_once __DIR__ . '/Common.php';
googleApiRequireAccess();
$id = filter_var($_POST['id_setting_google'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) googleApiJson(['status' => 'error', 'message' => 'The Google API setting ID is invalid.']);
try {
    $record = googleApiGetRecord((int) $id);
    if (!$record) googleApiJson(['status' => 'error', 'message' => 'The Google API setting was not found.']);
    googleApiJson(['status' => 'success', 'data' => [
        'id_setting_google' => (int) $record['id_setting_google'],
        'credential_env' => (string) $record['credential_env'],
        'client_id' => (string) $record['client_id'],
        'client_secret_set' => (string) $record['client_secret'] !== '',
        'status' => (int) $record['status'],
    ]]);
} catch (Throwable $exception) {
    error_log('[Google API detail] ' . $exception->getMessage());
    googleApiJson(['status' => 'error', 'message' => 'The Google API details could not be loaded.']);
}
?>
