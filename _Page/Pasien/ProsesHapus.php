<?php
/**
 * ProsesHapus.php
 * Menghapus data master pasien. Data klinis terkait ikut terhapus melalui ON DELETE CASCADE pada database.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Delete Patient')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    patientJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
patientRequireCsrf();

// ---------- Ambil Input ----------
$id = filter_var($_POST['patientId'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    patientJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    $lockStmt = $Conn->prepare('SELECT photo FROM patient WHERE patientId = :id FOR UPDATE');
    $lockStmt->execute([':id' => (int)$id]);
    $existing = $lockStmt->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'Patient was not found.'], 404);
    }

    $stmt = $Conn->prepare('DELETE FROM patient WHERE patientId = :id');
    $stmt->execute([':id' => (int)$id]);
    $Conn->commit();

    // Hapus file foto setelah record berhasil dihapus
    patientRemovePhoto($existing['photo'] ?? null);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Patient');
    patientJson(['status' => 'success', 'message' => 'Patient was deleted successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Patient delete] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to delete the patient record.'], 500);
}
