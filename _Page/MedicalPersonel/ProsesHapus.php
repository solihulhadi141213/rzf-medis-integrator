<?php
/**
 * ProsesHapus.php
 * Menghapus secara permanen data tenaga medis dan riwayat terkait.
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
    $Conn->beginTransaction();

    $stmt = $Conn->prepare(
        'DELETE FROM medical_personel
         WHERE medicalPersonelId = :id'
    );
    $stmt->execute([
        ':id' => (int)$id,
    ]);
    if ($stmt->rowCount() < 1) {
        $Conn->rollBack();
        medicalPersonelJson(['status' => 'error', 'message' => 'Medical personel was not found.'], 404);
    }

    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Medical Personel');
    medicalPersonelJson(['status' => 'success', 'message' => 'Medical personel was deleted successfully.']);
} catch (Throwable $exception) {
    $Conn->rollBack();
    error_log('[MedicalPersonel delete] ' . $exception->getMessage());
    medicalPersonelJson(['status' => 'error', 'message' => 'Unable to delete the medical personel record.'], 500);
}
