<?php
/**
 * ProsesTambahEpisodeOfCareResume.php
 * Memproses penambahan episode of care (validasi wajib, format, tanggal, duplikat), mengikat kunjungan awal
 * ke EOC baru (`encounter.episodeOfCareId`), lalu (opsional) mengirimnya ke resource EpisodeOfCare SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!eocResumeHasAccess('Create Episode Of Care')) {
    eocResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
eocResumeRequireCsrf();

$sendSatusehat = eocResumeInput('send_satusehat') === '1';
$patientId = eocResumePostId('patientId');
if ($patientId < 1) {
    eocResumeJson(['status' => 'error', 'message' => 'Patient is required.'], 422);
}

// ---------- Kunci per pasien selama validasi dan penyimpanan ----------
$lockName = 'eoc_resume_patient_' . $patientId;
if (!eocResumeAcquireLock($lockName)) {
    eocResumeJson(['status' => 'error', 'message' => 'Another episode of care for this patient is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
$episodeOfCareId = 0;
try {
    $Conn->beginTransaction();
    try {
        $data = eocResumeValidate(null, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        eocResumeReleaseLock($lockName);
        eocResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    $columns = eocResumeWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $Conn->prepare(
        'INSERT INTO episode_of_care (episodeOfCareCode, ' . implode(', ', $columns) . ', createAt, updateAt, createBy, updateBy)
         VALUES (:episodeOfCareCode, :' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    )->execute(eocResumeWritableParameters($data) + [
        ':episodeOfCareCode' => eocResumeGenerateCode(),
        ':createAt'          => $now,
        ':updateAt'          => $now,
        ':createBy'          => eocResumeAccountId(),
        ':updateBy'          => eocResumeAccountId(),
    ]);
    $episodeOfCareId = (int) $Conn->lastInsertId();

    // Kunjungan awal menjadi bagian dari episode of care
    $Conn->prepare('UPDATE encounter SET episodeOfCareId = :episodeId WHERE encounterId = :encounterId')
        ->execute([':episodeId' => $episodeOfCareId, ':encounterId' => $data['encounterId']]);

    // Kelengkapan data SATUSEHAT diperiksa sebelum disimpan; bila kurang, seluruh proses dibatalkan
    if ($sendSatusehat) {
        $missing = eocResumeMissing(eocResumeGetRecord($episodeOfCareId) ?? []);
        if ($missing) {
            $Conn->rollBack();
            eocResumeReleaseLock($lockName);
            eocResumeJson([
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
    eocResumeReleaseLock($lockName);
    error_log('[EOC Resume create] ' . $exception->getMessage());
    eocResumeJson(['status' => 'error', 'message' => 'The episode of care could not be saved.'], 500);
}
eocResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila pengiriman gagal; pengguna dapat mengirim ulang melalui badge Kirim atau form edit.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Episode Of Care');
    eocResumeJson(['status' => 'success', 'message' => 'Episode of care saved successfully.']);
}
try {
    $result = eocResumeSend($episodeOfCareId);
} catch (Throwable $exception) {
    error_log('[EOC Resume create SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Episode Of Care');
    eocResumeJson(['status' => 'success', 'message' => 'Episode of care saved and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Episode Of Care');
eocResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Episode of care saved, but sending to SATUSEHAT failed: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
