<?php
/**
 * ProsesEdit.php
 * Memproses perubahan data referensi pemeriksaan.
 * Kelas usia, gender, tipe hasil, dan interpretasi tetap boleh diubah walaupun data turunan sudah ada.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Update Observation Reference')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationRequireCsrf();

// ---------- Ambil Data Lama ----------
$id = observationPostId('observationReferenceId');
if ($id < 1) {
    observationJson(['status' => 'error', 'message' => 'The update request is invalid.'], 422);
}
try {
    $existing = observationGetRecord($id);
} catch (Throwable $exception) {
    error_log('[Observation update] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation reference could not be updated.'], 500);
}
if (!$existing) {
    observationJson(['status' => 'error', 'message' => 'The observation reference was not found.'], 404);
}

// ---------- Validasi Input ----------
try {
    $data = observationValidateRecord(observationReadPostData(), $id, $existing);
} catch (InvalidArgumentException $exception) {
    observationJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('[Observation update validate] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation reference could not be validated.'], 500);
}

// ---------- Proses Database ----------
try {
    $assignments = [];
    foreach (observationWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    // Bila tipe hasil menjadi Boolean dan belum ada nilai coded, nilai Ya/Tidak dibuat dalam transaksi yang sama
    $Conn->beginTransaction();
    $Conn->prepare(
        'UPDATE observation_reference SET ' . implode(', ', $assignments) . ', updateAt = :updateAt, updateBy = :updateBy
         WHERE observationReferenceId = :id'
    )->execute(observationWritableParameters($data) + [
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':updateBy' => observationAccountId(),
        ':id'       => $id,
    ]);
    $seeded = observationSeedBooleanCoded($id);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Observation Reference');
    observationJson([
        'status'  => 'success',
        'message' => $seeded
            ? 'Observation reference updated successfully with default Boolean coded values (Ya/Tidak).'
            : 'Observation reference updated successfully.',
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Observation update] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation reference could not be updated.'], 500);
}
