<?php
// Mengirimkan detail yang aman untuk modal, edit, dan konfirmasi hapus.
require_once __DIR__ . '/Common.php';
satuSehatRequireAccess('Detail Credential Satusehat');

$id = filter_var($_POST['credentialId'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    satuSehatJson(['status' => 'error', 'message' => 'The credential ID is invalid.']);
}

try {
    $row = satuSehatGetRecord((int) $id);
    if (!$row) {
        satuSehatJson(['status' => 'error', 'message' => 'The credential was not found.']);
    }

    // Client ID dan Client Secret dikirim untuk modal detail dan edit; token tetap tidak dikirim.
    satuSehatJson([
        'status' => 'success',
        'data' => [
            'credentialId' => (int) $row['credentialId'],
            'credentialName' => (string) $row['credentialName'],
            'baseUrl' => (string) $row['baseUrl'],
            'organizationId' => (string) $row['organizationId'],
            'clientKey' => (string) $row['clientKey'],
            'secretKey' => (string) $row['secretKey'],
            'status' => (int) $row['status'],
            'tokenExpired' => satuSehatFormatDate($row['tokenExpired'] ?? null),
            'createdDate' => satuSehatFormatDate($row['createdDate'] ?? null),
            'updatedDate' => satuSehatFormatDate($row['updatedDate'] ?? null),
        ],
    ]);
} catch (Throwable $exception) {
    error_log('[SATUSEHAT credential detail] ' . $exception->getMessage());
    satuSehatJson(['status' => 'error', 'message' => 'The credential details could not be loaded.']);
}
?>
