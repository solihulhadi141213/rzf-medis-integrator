<?php
// ProsesKirim.php
// Memproses pengiriman email uji menggunakan data email gateway.

require_once __DIR__ . '/Common.php';

emailGatewayRequireAccess();
emailGatewayRequireCsrf();

$id = filter_var($_POST['id_setting_email_gateway'] ?? '', FILTER_VALIDATE_INT);
$emailTo = emailGatewayInput('email_tujuan');
$nameTo = emailGatewayInput('nama_penerima');
$subject = emailGatewayInput('subject');
$message = emailGatewayInput('pesan');

if (!$id || $id < 1) {
    emailGatewayJson(['status' => 'error', 'message' => 'The email gateway ID is invalid.']);
}

if (!filter_var($emailTo, FILTER_VALIDATE_EMAIL)) {
    emailGatewayJson(['status' => 'error', 'message' => 'The recipient email address is invalid.']);
}

if ($nameTo === '') {
    emailGatewayJson(['status' => 'error', 'message' => 'The recipient name is required.']);
}

if ($subject === '') {
    emailGatewayJson(['status' => 'error', 'message' => 'The subject is required.']);
}

if ($message === '') {
    emailGatewayJson(['status' => 'error', 'message' => 'The message is required.']);
}

$gateway = emailGatewayGetRecordWithPassword((int) $id);
if (!$gateway) {
    emailGatewayJson(['status' => 'error', 'message' => 'The email gateway was not found.']);
}

$result = emailGatewaySendMail(
    $gateway,
    $subject,
    $emailTo,
    $nameTo,
    $message
);

if ($result['success']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Email Gateway');
}

emailGatewayJson([
    'status' => $result['success'] ? 'success' : 'error',
    'message' => $result['message'],
]);
