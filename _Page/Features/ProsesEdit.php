<?php
/**
 * ProsesEdit.php
 * Memperbarui metadata tanpa mengubah nama atau kunci izin fitur.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
featureRequireAccess('Update Kode Fitur');
featureRequireCsrf();

// ---------- Validasi input ----------
$id = filter_var(featurePost('id_service_feature', 20), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    featureJson(['status' => 'error', 'message' => 'The feature code ID is invalid.'], 422);
}

$category = featurePost('feature_category', 255);
[$description, $descriptionErrors] = featurePostDescription();
$errors = array_merge(featureValidateMetadata($category, $description), $descriptionErrors);
if ($errors) {
    featureJson([
        'status' => 'error',
        'message' => 'Please correct the highlighted fields.',
        'errors' => $errors,
    ], 422);
}

// ---------- Perbarui metadata ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare(
        'SELECT id_service_feature FROM service_feature WHERE id_service_feature = :id FOR UPDATE'
    );
    $lock->execute([':id' => (int) $id]);

    if (!$lock->fetchColumn()) {
        $Conn->rollBack();
        featureJson(['status' => 'error', 'message' => 'The feature code was not found.'], 404);
    }

    $stmt = $Conn->prepare(
        'UPDATE service_feature '
        . 'SET feature_category = :category, feature_description = :description '
        . 'WHERE id_service_feature = :id'
    );
    $stmt->execute([
        ':category' => $category,
        ':description' => $description,
        ':id' => (int) $id,
    ]);
    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Kode Fitur');
    featureJson(['status' => 'success', 'message' => 'The feature code was updated successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }

    error_log('[Feature code update] ' . $exception->getMessage());
    featureJson(['status' => 'error', 'message' => 'The feature code could not be updated.'], 500);
}
