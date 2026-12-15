<?php
/**
 * ProsesDetailAccount.php
 * Memuat detail akun atau pratinjau sebelum akun dihapus.
 */

require_once __DIR__ . '/Common.php';

// ---------- Tentukan izin berdasarkan aksi ----------
$action = accountPost('action', 30);
$allowedActions = ['detail' => 'Detail Account', 'delete_preview' => 'Delete Account'];
if (!isset($allowedActions[$action])) {
    accountJson(['status' => 'error', 'message' => 'The requested account action is invalid.'], 422);
}
accountRequireAccess($allowedActions[$action]);
accountRequireCsrf();
$id = filter_var(accountPost('accountId', 12), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    accountJson(['status' => 'error', 'message' => 'A valid account ID is required.'], 422);
}

// ---------- Ambil detail akun dan relasi ----------
try {
    $record = accountGetRecord((int) $id);
    if (!$record) {
        accountJson(['status' => 'error', 'message' => 'The account was not found.'], 404);
    }
    $record['accountId'] = (int) $record['accountId'];
    $record['status'] = (int) $record['status'];
    $record['createdDate'] = accountFormatDate($record['createdDate'] ?? null);
    $record['updatedDate'] = accountFormatDate($record['updatedDate'] ?? null);
    $record['is_current_account'] = (int) $id === (int) $SessionIdAkses;

    if ($action === 'detail') {
        $photoName = (string) ($record['photo'] ?? '');
        $photoPath = __DIR__ . '/../../Storage/Img/Account/' . basename($photoName);
        $record['photo_url'] = $photoName !== '' && basename($photoName) === $photoName && is_file($photoPath)
            ? 'Storage/Img/Account/' . rawurlencode($photoName)
            : 'Storage/Img/Account/No-Image.png';
        $record['service_features'] = accountGetFeatures((int) $id);
    }
    unset($record['photo']);
    accountJson(['status' => 'success', 'data' => $record]);
} catch (Throwable $exception) {
    error_log('[Account detail] ' . $exception->getMessage());
    accountJson(['status' => 'error', 'message' => 'The account details could not be loaded.'], 500);
}
