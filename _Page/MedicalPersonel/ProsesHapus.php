<?php
/**
 * ProsesHapus.php
 * Menonaktifkan data tenaga medis tanpa menghapus riwayat terkait.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('Delete Medical Personel')) {
    medicalPersonelJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicalPersonelRequireCsrf();

$id = filter_var($_POST['medicalPersonelId'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    medicalPersonelJson(['status' => 'error', 'message' => 'The medical personel ID is invalid.'], 422);
}

try {
    $stmt = $Conn->prepare(
        'UPDATE medical_personel
         SET status = 0, updatedBy = :updatedBy, updatedDate = :updatedDate
         WHERE medicalPersonelId = :id AND status = 1'
    );
    $stmt->execute([
        ':updatedBy' => (int)$SessionIdAkses,
        ':updatedDate' => gmdate('Y-m-d H:i:s'),
        ':id' => (int)$id,
    ]);
    if ($stmt->rowCount() < 1) {
        medicalPersonelJson(['status' => 'error', 'message' => 'Medical personel was not found.'], 404);
    }
    medicalPersonelJson(['status' => 'success', 'message' => 'Medical personel was deactivated successfully.']);
} catch (Throwable $exception) {
    error_log('[MedicalPersonel delete] ' . $exception->getMessage());
    medicalPersonelJson(['status' => 'error', 'message' => 'Unable to deactivate the medical personel record.'], 500);
}
