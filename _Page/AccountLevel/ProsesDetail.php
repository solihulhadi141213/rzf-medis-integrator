<?php
/**
 * ProsesDetail.php
 * Memuat detail Level Akses atau pratinjau sebelum penghapusan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
$action = accountLevelPost('action');
$allowedActions = [
    'detail' => 'Detail Account Level',
    'delete_preview' => 'Delete Account Level',
];
if (!isset($allowedActions[$action])) {
    accountLevelJson(['status' => 'error', 'message' => 'The requested account level action is invalid.'], 422);
}
accountLevelRequireAccess($allowedActions[$action]);
accountLevelRequireCsrf();

// ---------- Validasi ID ----------
$id = filter_var(accountLevelPost('id_account_level'), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    accountLevelJson(['status' => 'error', 'message' => 'A valid account level ID is required.'], 422);
}

// ---------- Ambil detail dan relasi ----------
try {
    $record = accountLevelGetRecord((int) $id);
    if (!$record) {
        accountLevelJson(['status' => 'error', 'message' => 'The account level was not found.'], 404);
    }

    $record['id_account_level'] = (int) $record['id_account_level'];
    $record['account_count'] = (int) $record['account_count'];
    if ($action === 'detail') {
        $record['features'] = accountLevelGetFeatures((int) $id);
    }
    $record['is_current_level'] = (int) $id === (int) ($SessionIdAccountLevel ?: 0);

    accountLevelJson(['status' => 'success', 'data' => $record]);
} catch (Throwable $exception) {
    error_log('[Account level detail] ' . $exception->getMessage());
    accountLevelJson(['status' => 'error', 'message' => 'The account level details could not be loaded.'], 500);
}
