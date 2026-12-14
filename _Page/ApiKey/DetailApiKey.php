<?php
// Mengirim detail API Key tanpa pernah mengirimkan hash client_key ke browser.
require_once __DIR__ . '/Common.php';
apiKeyRequireAccess('List Credential');
$id = filter_var($_POST['id_api_key'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) apiKeyJson(['status' => 'error', 'message' => 'The API key ID is invalid.']);
try {
    $record = apiKeyGetRecord((int) $id);
    if (!$record) apiKeyJson(['status' => 'error', 'message' => 'The API key was not found.']);
    apiKeyJson(['status' => 'success', 'data' => [
        'id_api_key' => (int) $record['id_api_key'], 'api_name' => (string) $record['api_name'],
        'api_description' => (string) $record['api_description'], 'client_id' => (string) $record['client_id'],
        'expired_duration' => (int) $record['expired_duration'], 'status' => (int) $record['status'],
        'datetime_create' => apiKeyFormatDate($record['datetime_create']), 'datetime_update' => apiKeyFormatDate($record['datetime_update']),
        'client_key_recoverable' => false,
    ]]);
} catch (Throwable $exception) {
    error_log('[API Key detail] ' . $exception->getMessage());
    apiKeyJson(['status' => 'error', 'message' => 'The API key details could not be loaded.']);
}
?>
