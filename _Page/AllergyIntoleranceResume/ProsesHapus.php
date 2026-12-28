<?php
/**
 * ProsesHapus.php
 * Menghapus permanen data alergi pasien (tabel allergy tidak memiliki kolom status untuk soft delete).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergyHasAccess('Delete Allergy')) {
    allergyJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
allergyRequireCsrf();

// ---------- Ambil Input ----------
$allergyId = allergyPostId('allergyId');
if ($allergyId < 1) {
    allergyJson(['status' => 'error', 'message' => 'The allergy ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $stmt = $Conn->prepare('DELETE FROM allergy WHERE allergyId = :id');
    $stmt->execute([':id' => $allergyId]);
    if ($stmt->rowCount() < 1) {
        allergyJson(['status' => 'error', 'message' => 'The allergy data was not found.'], 404);
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Allergy');
    allergyJson(['status' => 'success', 'message' => 'Allergy data deleted permanently.']);
} catch (Throwable $exception) {
    error_log('[Allergy delete] ' . $exception->getMessage());
    allergyJson(['status' => 'error', 'message' => 'The allergy data could not be deleted.'], 500);
}
