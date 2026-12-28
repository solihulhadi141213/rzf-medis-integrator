<?php
/**
 * ProsesHapus.php
 * Menghapus Level Akses dan menolak penghapusan level akun aktif peminta.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
accountLevelRequireAccess('Delete Account Level');
accountLevelRequireCsrf();

// ---------- Validasi identitas data ----------
$id = filter_var(accountLevelPost('id_account_level'), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    accountLevelJson(['status' => 'error', 'message' => 'A valid account level ID is required.'], 422);
}

// ---------- Lindungi level akun peminta dan hapus secara atomik ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare(
        'SELECT id_account_level FROM account_level WHERE id_account_level = :id FOR UPDATE'
    );
    $lock->execute([':id' => (int) $id]);
    if (!$lock->fetchColumn()) {
        $Conn->rollBack();
        accountLevelJson(['status' => 'error', 'message' => 'The account level was not found.'], 404);
    }

    if ((int) $id === (int) ($SessionIdAccountLevel ?: 0)) {
        $Conn->rollBack();
        accountLevelJson([
            'status' => 'error',
            'message' => 'You cannot delete the account level assigned to your own account.',
        ], 409);
    }

    $delete = $Conn->prepare('DELETE FROM account_level WHERE id_account_level = :id');
    $delete->execute([':id' => (int) $id]);
    if ($delete->rowCount() !== 1) {
        $Conn->rollBack();
        accountLevelJson(['status' => 'error', 'message' => 'The account level could not be deleted.'], 409);
    }

    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Account Level');
    accountLevelJson(['status' => 'success', 'message' => 'The account level was deleted successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }

    error_log('[Account level delete] ' . $exception->getMessage());
    accountLevelJson(['status' => 'error', 'message' => 'The account level could not be deleted.'], 500);
}
