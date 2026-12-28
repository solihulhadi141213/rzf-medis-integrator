<?php
/**
 * ProsesIzinAccount.php
 * Menyelaraskan izin service feature pada account_permission.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses, token, dan validasi pilihan ----------
accountRequireAccess('Update Account Permission');
accountRequireCsrf();
$id = filter_var(accountPost('accountId', 12), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    accountJson(['status' => 'error', 'message' => 'A valid account ID is required.'], 422);
}
[$featureIds, $featureError] = accountValidateFeatureSelection();
if ($featureError !== null) {
    accountJson(['status' => 'error', 'message' => $featureError, 'errors' => ['id_service_feature' => $featureError]], 422);
}

// ---------- Simpan perubahan izin secara atomik ----------
try {
    $Conn->beginTransaction();
    $accountLock = $Conn->prepare('SELECT accountId FROM account WHERE accountId = :id FOR UPDATE');
    $accountLock->execute([':id' => (int) $id]);
    if (!$accountLock->fetchColumn()) {
        $Conn->rollBack();
        accountJson(['status' => 'error', 'message' => 'The account was not found.'], 404);
    }

    $placeholders = implode(',', array_fill(0, count($featureIds), '?'));
    $delete = $Conn->prepare(
        'DELETE FROM account_permission WHERE accountId = ? AND id_service_feature NOT IN (' . $placeholders . ')'
    );
    $delete->execute(array_merge([(int) $id], $featureIds));

    $current = $Conn->prepare('SELECT id_service_feature FROM account_permission WHERE accountId = :id');
    $current->execute([':id' => (int) $id]);
    $currentIds = array_map('intval', $current->fetchAll(PDO::FETCH_COLUMN));
    $insert = $Conn->prepare('INSERT INTO account_permission (accountId, id_service_feature) VALUES (:account_id, :feature_id)');
    foreach (array_diff($featureIds, $currentIds) as $featureId) {
        $insert->execute([':account_id' => (int) $id, ':feature_id' => (int) $featureId]);
    }

    $update = $Conn->prepare('UPDATE account SET updatedBy = :actor, updatedDate = :updated WHERE accountId = :id');
    $update->execute([':actor' => (int) $SessionIdAkses, ':updated' => gmdate('Y-m-d H:i:s'), ':id' => (int) $id]);
    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Account Permission');
    accountJson(['status' => 'success', 'message' => 'The account permissions were updated successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Account permission update] ' . $exception->getMessage());
    accountJson(['status' => 'error', 'message' => 'The account permissions could not be updated.'], 500);
}
