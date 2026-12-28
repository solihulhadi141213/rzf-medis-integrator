<?php
/**
 * ProsesEditCarePlanReference.php
 * Memperbarui referensi rencana perawatan dan mencatat waktu (UTC) serta akun pengubah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanReferenceHasAccess('Update Care Plan Reference')) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
carePlanReferenceRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
$id = carePlanReferencePostId('CarePlanReferenceId');
if ($id < 1) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'The care plan reference ID is invalid.'], 422);
}
try {
    $data = carePlanReferenceValidate($_POST);
} catch (InvalidArgumentException $exception) {
    carePlanReferenceJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    if (!carePlanReferenceGetRecord($id, true)) {
        $Conn->rollBack();
        carePlanReferenceJson(['status' => 'error', 'message' => 'The care plan reference was not found.'], 404);
    }
    $duplicate = carePlanReferenceFindDuplicate($data, $id);
    if ($duplicate !== null) {
        $Conn->rollBack();
        carePlanReferenceJson(['status' => 'error', 'message' => $duplicate], 409);
    }

    $stmt = $Conn->prepare(
        'UPDATE care_plan_reference SET
            CarePlanCategoryName = :name, CarePlanCategoryCode = :code, CarePlanCategoryDisplay = :display,
            CarePlanCategorySystem = :system, UpdateAt = :updateAt, UpdateBy = :updateBy
         WHERE CarePlanReferenceId = :id'
    );
    $stmt->execute([
        ':name'     => $data['CarePlanCategoryName'],
        ':code'     => $data['CarePlanCategoryCode'],
        ':display'  => $data['CarePlanCategoryDisplay'],
        ':system'   => $data['CarePlanCategorySystem'],
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':updateBy' => carePlanReferenceAccountId(),
        ':id'       => $id,
    ]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Care Plan Reference');
    carePlanReferenceJson(['status' => 'success', 'message' => 'Referensi rencana perawatan berhasil diperbarui.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[CarePlanReference update] ' . $exception->getMessage());
    carePlanReferenceJson(['status' => 'error', 'message' => 'The care plan reference could not be updated.'], 500);
}
