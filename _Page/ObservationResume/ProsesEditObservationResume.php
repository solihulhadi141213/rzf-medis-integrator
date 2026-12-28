<?php
/**
 * ProsesEditObservationResume.php
 * Memproses perubahan hasil pemeriksaan (pasien dan kunjungan tetap), menghitung ulang interpretasi,
 * dan (opsional) mengirim/memperbarui resource Observation SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Edit Observation Resume')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationResumeRequireCsrf();

// ---------- Ambil Input ----------
$observationResumeId = observationPostId('observationResumeId');
if ($observationResumeId < 1) {
    observationJson(['status' => 'error', 'message' => 'The observation result ID is invalid.'], 422);
}
$sendSatusehat = observationInput('send_satusehat') === '1';

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar validasi dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT * FROM observation_result WHERE observationResumeId = :id FOR UPDATE');
    $lock->execute([':id' => $observationResumeId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        observationJson(['status' => 'error', 'message' => 'The observation result was not found.'], 404);
    }

    try {
        $data = observationResumeValidate($existing, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        observationJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    // Saat dikirim ke SATUSEHAT, ID Observation lama dipertahankan agar resource diperbarui (PUT)
    if ($sendSatusehat) {
        $data['satuSehatCode'] = trim((string) ($existing['satuSehatCode'] ?? '')) !== '' ? $existing['satuSehatCode'] : null;
    }

    $assignments = [];
    foreach (observationResumeWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $Conn->prepare(
        'UPDATE observation_result SET ' . implode(', ', $assignments) . ', updateAt = :updateAt, updateBy = :updateBy
         WHERE observationResumeId = :observationResumeId'
    )->execute(observationResumeWritableParameters($data) + [
        ':updateAt'            => gmdate('Y-m-d H:i:s'),
        ':updateBy'            => observationAccountId(),
        ':observationResumeId' => $observationResumeId,
    ]);

    // Kelengkapan data SATUSEHAT diperiksa sebelum disimpan; bila kurang, perubahan dibatalkan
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
    error_log('[Observation Resume update] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation result could not be updated.'], 500);
}

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila pengiriman gagal; pengguna dapat mengirim ulang melalui form edit.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Observation Resume');
    observationJson(['status' => 'success', 'message' => 'Observation result updated successfully.']);
}
try {
    $result = observationResumeSend($observationResumeId);
} catch (Throwable $exception) {
    error_log('[Observation Resume update SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Observation Resume');
    observationJson(['status' => 'success', 'message' => 'Observation result updated and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Observation Resume');
observationJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Observation result updated, but sending to SATUSEHAT failed: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
