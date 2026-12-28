<?php
// Menambahkan atau memperbarui API Key; client_key hanya disimpan sebagai hash.
require_once __DIR__ . '/Common.php';
$idRaw = apiKeyPost('id_api_key', 20);
$id = $idRaw === '' ? 0 : filter_var($idRaw, FILTER_VALIDATE_INT);
$isUpdate = $idRaw !== '';
if ($isUpdate && (!$id || $id < 1)) {
    apiKeyJson(['status' => 'error', 'message' => 'The API key ID is invalid.']);
}
apiKeyRequireAccess($isUpdate ? 'Update Credential' : 'Create Credential');
apiKeyRequireCsrf();

$apiName = apiKeyPost('api_name', 255);
$apiDescription = apiKeyPost('api_description', 10000);
$clientId = apiKeyPost('client_id', 255);
$clientKey = apiKeyPost('client_key', 255);
$durationRaw = apiKeyPost('expired_duration', 20);
$statusRaw = apiKeyPost('status', 1);
$duration = filter_var($durationRaw, FILTER_VALIDATE_INT);
if ($apiName === '' || mb_strlen($apiName) > 255 || $apiDescription === '' || $clientId === ''
    || $duration === false || $duration < 1 || !in_array($statusRaw, ['0', '1'], true)
    || (!$isUpdate && $clientKey === '') || ($clientKey !== '' && strlen($clientKey) < 16)) {
    apiKeyJson(['status' => 'error', 'message' => 'Please provide valid API key details.']);
}
if (!preg_match('/^[a-zA-Z0-9._-]+$/', $clientId)) {
    apiKeyJson(['status' => 'error', 'message' => 'Client ID may contain only letters, numbers, dots, underscores, and hyphens.']);
}

try {
    $Conn->beginTransaction();
    // Memeriksa duplikasi Client ID di dalam transaksi.
    $duplicate = $Conn->prepare('SELECT id_api_key FROM api_key WHERE client_id = :client_id AND id_api_key <> :id LIMIT 1 FOR UPDATE');
    $duplicate->execute([':client_id' => $clientId, ':id' => $isUpdate ? (int) $id : 0]);
    if ($duplicate->fetchColumn() !== false) {
        $Conn->rollBack();
        apiKeyJson(['status' => 'error', 'message' => 'The Client ID is already in use.']);
    }
    $existing = $isUpdate ? apiKeyGetRecord((int) $id) : null;
    if ($isUpdate && !$existing) {
        $Conn->rollBack();
        apiKeyJson(['status' => 'error', 'message' => 'The API key was not found.']);
    }
    $now = gmdate('Y-m-d H:i:s');
    $oneTimeClientKey = null;
    if ($isUpdate) {
        if ($clientKey !== '') {
            $hashedKey = password_hash($clientKey, PASSWORD_DEFAULT);
            if ($hashedKey === false) throw new RuntimeException('Client key hashing failed.');
            $sql = 'UPDATE api_key SET api_name = :name, api_description = :description, client_id = :client_id, client_key = :client_key, expired_duration = :duration, datetime_update = :updated, status = :status WHERE id_api_key = :id';
            $oneTimeClientKey = $clientKey;
        } else {
            $sql = 'UPDATE api_key SET api_name = :name, api_description = :description, client_id = :client_id, expired_duration = :duration, datetime_update = :updated, status = :status WHERE id_api_key = :id';
        }
        $values = [':name' => $apiName, ':description' => $apiDescription, ':client_id' => $clientId, ':duration' => (int) $duration, ':updated' => $now, ':status' => (int) $statusRaw, ':id' => (int) $id];
        if ($clientKey !== '') $values[':client_key'] = $hashedKey;
        $stmt = $Conn->prepare($sql);
        $stmt->execute($values);
        // Mencabut token yang diterbitkan untuk kredensial lama atau yang dinonaktifkan.
        if ($clientKey !== '' || $statusRaw === '0') {
            $revoke = $Conn->prepare('DELETE FROM api_token WHERE id_api_key = :id');
            $revoke->execute([':id' => (int) $id]);
        }
        $savedId = (int) $id;
    } else {
        // Mengikuti batas maksimal API Key yang berlaku pada endpoint API.
        $existingKeys = $Conn->query('SELECT id_api_key FROM api_key ORDER BY id_api_key FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
        if (count($existingKeys) >= 10) {
            $Conn->rollBack();
            apiKeyJson(['status' => 'error', 'message' => 'The maximum number of 10 API keys has been reached.']);
        }
        $hashedKey = password_hash($clientKey, PASSWORD_DEFAULT);
        if ($hashedKey === false) throw new RuntimeException('Client key hashing failed.');
        $stmt = $Conn->prepare('INSERT INTO api_key (api_name, api_description, client_id, client_key, expired_duration, datetime_create, datetime_update, status) VALUES (:name, :description, :client_id, :client_key, :duration, :created, :updated, :status)');
        $stmt->execute([':name' => $apiName, ':description' => $apiDescription, ':client_id' => $clientId, ':client_key' => $hashedKey, ':duration' => (int) $duration, ':created' => $now, ':updated' => $now, ':status' => (int) $statusRaw]);
        $savedId = (int) $Conn->lastInsertId();
        $oneTimeClientKey = $clientKey;
    }
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, $isUpdate ? 'Update Credential' : 'Create Credential');
    apiKeyJson(['status' => 'success', 'message' => 'API key saved successfully.', 'id_api_key' => $savedId, 'client_key' => $oneTimeClientKey]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) $Conn->rollBack();
    error_log('[API Key save] ' . $exception->getMessage());
    apiKeyJson(['status' => 'error', 'message' => 'The API key could not be saved.']);
}
?>
