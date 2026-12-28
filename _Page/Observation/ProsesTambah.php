<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data referensi pemeriksaan baru (status otomatis Active).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Create Observation Reference')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
try {
    $data = observationValidateRecord(observationReadPostData());
} catch (InvalidArgumentException $exception) {
    observationJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('[Observation create validate] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation reference could not be validated.'], 500);
}

// ---------- Proses Database ----------
// Tipe hasil Boolean langsung dibuatkan nilai coded Ya/Tidak dalam transaksi yang sama.
try {
    $columns = observationWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $accountId = observationAccountId();
    $Conn->beginTransaction();
    $Conn->prepare(
        'INSERT INTO observation_reference (' . implode(', ', $columns) . ', createAt, updateAt, createBy, updateBy)
         VALUES (:' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    )->execute(observationWritableParameters($data) + [
        ':createAt' => $now,
        ':updateAt' => $now,
        ':createBy' => $accountId,
        ':updateBy' => $accountId,
    ]);
    $id = (int) $Conn->lastInsertId();
    $seeded = observationSeedBooleanCoded($id);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Observation Reference');
    observationJson([
        'status'  => 'success',
        'message' => $seeded
            ? 'Observation reference saved successfully with default Boolean coded values (Ya/Tidak).'
            : 'Observation reference saved successfully.',
        'id'      => $id,
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Observation create] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation reference could not be saved.'], 500);
}
