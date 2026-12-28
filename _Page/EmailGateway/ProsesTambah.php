<?php
// ProsesTambah.php
// Memproses penyimpanan data email gateway baru.

require_once __DIR__ . '/Common.php';

emailGatewayRequireAccess();
emailGatewayRequireCsrf();

$data = emailGatewayParseForm();

if ($data['id'] !== null) {
    emailGatewayJson(['status' => 'error', 'message' => 'Create requests must not include an ID.']);
}

$validationError = emailGatewayValidateForm($data, false);
if ($validationError !== null) {
    emailGatewayJson(['status' => 'error', 'message' => $validationError]);
}

$result = emailGatewayPersist($data);
if (($result['status'] ?? '') === 'success') {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Email Gateway');
}
emailGatewayJson($result);
