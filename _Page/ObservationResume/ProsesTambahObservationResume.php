<?php
/**
 * ProsesTambahObservationResume.php
 * Memproses penambahan hasil pemeriksaan pasien (interpretasi dihitung otomatis), lalu (opsional)
 * mengirimnya ke resource Observation SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Tambah Observation Resume')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationResumeRequireCsrf();

$sendSatusehat = observationInput('send_satusehat') === '1';

// ---------- Ambil dan Validasi Input ----------
try {
    $data = observationResumeValidate(null, $sendSatusehat);
} catch (InvalidArgumentException $exception) {
    observationJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('[Observation Resume create validate] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation result could not be validated.'], 500);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();
    $columns = observationResumeWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $accountId = observationAccountId();
    $Conn->prepare(
        'INSERT INTO observation_result (' . implode(', ', $columns) . ', createAt, updateAt, createBy, updateBy)
         VALUES (:' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    )->execute(observationResumeWritableParameters($data) + [
        ':createAt' => $now,
        ':updateAt' => $now,
        ':createBy' => $accountId,
        ':updateBy' => $accountId,
    ]);
    $observationResumeId = (int) $Conn->lastInsertId();

    // Kelengkapan data SATUSEHAT diperiksa sebelum disimpan; bila kurang, seluruh proses dibatalkan
    if ($sendSatusehat) {
        $missing = observationResumeMissing(observationResumeGetRecord($observationResumeId) ?? []);
        if ($missing) {
            $Conn->rollBack();
            observationJson([
                'status'  => 'error',
                'message' => 'The data cannot be sent to SATUSEHAT yet. Complete the following, or uncheck the SATUSEHAT option:',
                'missing' => $missing,
            ], 422);
        }
    }
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Observation Resume create] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation result could not be saved.'], 500);
}

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila pengiriman gagal; pengguna dapat mengirim ulang melalui form edit.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Observation Resume');
    observationJson(['status' => 'success', 'message' => 'Observation result saved successfully.']);
}
try {
    $result = observationResumeSend($observationResumeId);
} catch (Throwable $exception) {
    error_log('[Observation Resume create SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Observation Resume');
    observationJson(['status' => 'success', 'message' => 'Observation result saved and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Observation Resume');
observationJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Observation result saved, but sending to SATUSEHAT failed: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
