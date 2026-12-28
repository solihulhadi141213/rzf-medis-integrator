<?php
/**
 * ProsesHapusIcd.php
 * Menghapus satu data referensi ICD.
 */

require_once __DIR__ . '/Common.php';

if (!icdHasAccess('Delete ICD')) {
    icdJson(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
}
icdRequireCsrf();

$id = filter_var($_POST['id_icd'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    icdJson(['status' => 'error', 'message' => 'ID ICD tidak valid.'], 422);
}

try {
    $stmt = $Conn->prepare('DELETE FROM icd WHERE id_icd = :id');
    $stmt->execute([':id' => (int) $id]);
    if ($stmt->rowCount() < 1) {
        icdJson(['status' => 'error', 'message' => 'Data ICD tidak ditemukan.'], 404);
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete ICD');
    icdJson(['status' => 'success', 'message' => 'Referensi ICD berhasil dihapus.']);
} catch (PDOException $exception) {
    error_log('[ICD delete] ' . $exception->getMessage());
    $message = $exception->getCode() === '23000'
        ? 'Data ICD sedang digunakan dan tidak dapat dihapus.'
        : 'Gagal menghapus referensi ICD.';
    icdJson(['status' => 'error', 'message' => $message], 409);
} catch (Throwable $exception) {
    error_log('[ICD delete] ' . $exception->getMessage());
    icdJson(['status' => 'error', 'message' => 'Gagal menghapus referensi ICD.'], 500);
}
