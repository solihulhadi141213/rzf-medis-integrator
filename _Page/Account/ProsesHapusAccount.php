<?php
/**
 * ProsesHapusAccount.php
 * Menghapus akun selain akun yang sedang digunakan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses, token, dan validasi identitas ----------
accountRequireAccess('Delete Account');
accountRequireCsrf();
$id = filter_var(accountPost('accountId', 12), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    accountJson(['status' => 'error', 'message' => 'A valid account ID is required.'], 422);
}
if ((int) $id === (int) $SessionIdAkses) {
    accountJson(['status' => 'error', 'message' => 'You cannot delete the account currently in use.'], 409);
}

// ---------- Hapus data dan relasi akun ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT accountId, photo FROM account WHERE accountId = :id FOR UPDATE');
    $lock->execute([':id' => (int) $id]);
    $record = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$record) {
        $Conn->rollBack();
        accountJson(['status' => 'error', 'message' => 'The account was not found.'], 404);
    }

    $delete = $Conn->prepare('DELETE FROM account WHERE accountId = :id');
    $delete->execute([':id' => (int) $id]);
    if ($delete->rowCount() !== 1) {
        $Conn->rollBack();
        accountJson(['status' => 'error', 'message' => 'The account could not be deleted.'], 409);
    }
    $Conn->commit();

    accountDeletePhotoFile(isset($record['photo']) ? (string) $record['photo'] : null);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Account');
    accountJson(['status' => 'success', 'message' => 'The account was deleted successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Account delete] ' . $exception->getMessage());
    accountJson(['status' => 'error', 'message' => 'The account could not be deleted.'], 500);
}
