<?php
// Menyimpan atau memperbarui kredensial SATUSEHAT secara aman.
require_once __DIR__ . '/Common.php';
$id = filter_var(satuSehatPostString('credentialId'), FILTER_VALIDATE_INT);
$isUpdate = $id !== false && $id !== null && (int) $id > 0;
satuSehatRequireAccess($isUpdate ? 'Update Credential Satusehat' : 'Create Credential Satusehat');
satuSehatRequireCsrf();

$name = satuSehatPostString('credentialName');
$baseUrl = rtrim(satuSehatPostString('baseUrl'), '/');
$organizationId = satuSehatPostString('organizationId');
$clientKey = satuSehatPostString('clientKey');
$secretKey = satuSehatPostString('secretKey');
$statusValue = satuSehatPostString('status');
if ($name === '' || mb_strlen($name) > 255 || $organizationId === '' || mb_strlen($organizationId) > 255
    || strlen($baseUrl) > 255 || !filter_var($baseUrl, FILTER_VALIDATE_URL)
    || strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME)) !== 'https'
    || !in_array($statusValue, ['0', '1'], true)
    || (!$isUpdate && ($clientKey === '' || $secretKey === ''))
    || strlen($clientKey) > 255 || strlen($secretKey) > 255) {
    satuSehatJson(['status' => 'error', 'message' => 'Please provide valid credential details.']);
}

try {
    $Conn->beginTransaction();
    // Mengunci baris agar perubahan status aktif berlangsung berurutan.
    $lock = $Conn->query('SELECT credentialId FROM satusehat ORDER BY credentialId FOR UPDATE');
    $lock->fetchAll(PDO::FETCH_COLUMN);
    $existing = $isUpdate ? satuSehatGetRecord((int) $id) : null;
    if ($isUpdate && !$existing) {
        $Conn->rollBack();
        satuSehatJson(['status' => 'error', 'message' => 'The credential was not found.']);
    }
    if ($isUpdate) {
        $clientKey = $clientKey !== '' ? $clientKey : (string) $existing['clientKey'];
        $secretKey = $secretKey !== '' ? $secretKey : (string) $existing['secretKey'];
    }
    if ($statusValue === '1') {
        $deactivate = $Conn->prepare('UPDATE satusehat SET status = 0 WHERE status = 1');
        $deactivate->execute();
    }
    $now = gmdate('Y-m-d H:i:s');
    if ($isUpdate) {
        $stmt = $Conn->prepare('UPDATE satusehat SET credentialName = :name, baseUrl = :url, organizationId = :organization, clientKey = :client, secretKey = :secret, status = :status, token = NULL, tokenExpired = NULL, updatedDate = :updated WHERE credentialId = :id');
        $stmt->execute([':name' => $name, ':url' => $baseUrl, ':organization' => $organizationId, ':client' => $clientKey, ':secret' => $secretKey, ':status' => (int) $statusValue, ':updated' => $now, ':id' => (int) $id]);
    } else {
        $stmt = $Conn->prepare('INSERT INTO satusehat (credentialName, baseUrl, organizationId, clientKey, secretKey, status, createdDate, updatedDate) VALUES (:name, :url, :organization, :client, :secret, :status, :created, :updated)');
        $stmt->execute([':name' => $name, ':url' => $baseUrl, ':organization' => $organizationId, ':client' => $clientKey, ':secret' => $secretKey, ':status' => (int) $statusValue, ':created' => $now, ':updated' => $now]);
    }
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, $isUpdate ? 'Update Credential Satusehat' : 'Create Credential Satusehat');
    satuSehatJson(['status' => 'success', 'message' => 'Credential saved successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) $Conn->rollBack();
    error_log('[SATUSEHAT credential save] ' . $exception->getMessage());
    satuSehatJson(['status' => 'error', 'message' => 'The credential could not be saved.']);
}
?>
