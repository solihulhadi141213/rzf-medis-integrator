<?php
// ProsesHapus.php
// Memproses penghapusan data email gateway.

require_once __DIR__ . '/Common.php';

emailGatewayRequireAccess();
emailGatewayRequireCsrf();

$id = filter_var($_POST['id_setting_email_gateway'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    emailGatewayJson(['status' => 'error', 'message' => 'The email gateway ID is invalid.']);
}

$emailGatewayJson = emailGatewayDelete((int) $id);
if (($emailGatewayJson['status'] ?? '') === 'success') {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Email Gateway');
}
emailGatewayJson($emailGatewayJson);
