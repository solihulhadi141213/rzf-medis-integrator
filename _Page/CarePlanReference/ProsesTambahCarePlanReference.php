<?php
/**
 * ProsesTambahCarePlanReference.php
 * Validasi (mandatory, format, duplikat Code dan nama), sanitasi, lalu simpan referensi rencana perawatan baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanReferenceHasAccess('Create Care Plan Reference')) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
carePlanReferenceRequireCsrf();

// ---------- Validasi ----------
try {
    $data = carePlanReferenceValidate($_POST);
} catch (InvalidArgumentException $exception) {
    carePlanReferenceJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Proses ----------
try {
    $duplicate = carePlanReferenceFindDuplicate($data);
    if ($duplicate !== null) {
        carePlanReferenceJson(['status' => 'error', 'message' => $duplicate], 409);
    }
    $id = carePlanReferenceInsert($data, carePlanReferenceAccountId());
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Care Plan Reference');
    carePlanReferenceJson(['status' => 'success', 'message' => 'Referensi rencana perawatan berhasil ditambahkan.', 'id' => $id]);
} catch (Throwable $exception) {
    error_log('[CarePlanReference create] ' . $exception->getMessage());
    carePlanReferenceJson(['status' => 'error', 'message' => 'The care plan reference could not be saved.'], 500);
}
