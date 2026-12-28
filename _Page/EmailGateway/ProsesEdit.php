<?php
// ProsesEdit.php
// Memproses perubahan data email gateway.

require_once __DIR__ . '/Common.php';

emailGatewayRequireAccess();
emailGatewayRequireCsrf();

$data = emailGatewayParseForm();

if ($data['id'] === null) {
    emailGatewayJson(['status' => 'error', 'message' => 'The email gateway ID is invalid.']);
}

$validationError = emailGatewayValidateForm($data, true);
if ($validationError !== null) {
    emailGatewayJson(['status' => 'error', 'message' => $validationError]);
}

$result = emailGatewayPersist($data);
if (($result['status'] ?? '') === 'success') {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Email Gateway');
}
emailGatewayJson($result);
