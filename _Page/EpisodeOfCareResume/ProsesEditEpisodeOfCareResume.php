<?php
/**
 * ProsesEditEpisodeOfCareResume.php
 * Memproses perubahan episode of care (pasien dan kunjungan awal tetap, K10), mencatat waktu dan pengguna
 * yang mengubah, dan (opsional) mengirim ke SATUSEHAT: PUT bila ID sudah ada, POST bila belum (K11).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!eocResumeHasAccess('Update Episode Of Care')) {
    eocResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
eocResumeRequireCsrf();

// ---------- Ambil Input ----------
$episodeOfCareId = eocResumePostId('episodeOfCareId');
if ($episodeOfCareId < 1) {
    eocResumeJson(['status' => 'error', 'message' => 'The episode of care ID is invalid.'], 422);
}
$sendSatusehat = eocResumeInput('send_satusehat') === '1';

// ---------- Kunci per pasien (pasien diambil dari data tersimpan) ----------
try {
    $patientStmt = $Conn->prepare('SELECT patientId FROM episode_of_care WHERE episodeOfCareId = :id LIMIT 1');
    $patientStmt->execute([':id' => $episodeOfCareId]);
    $patientId = (int) $patientStmt->fetchColumn();
} catch (Throwable $exception) {
    error_log('[EOC Resume update lookup] ' . $exception->getMessage());
    eocResumeJson(['status' => 'error', 'message' => 'The episode of care could not be updated.'], 500);
}
if ($patientId < 1) {
    eocResumeJson(['status' => 'error', 'message' => 'The episode of care was not found.'], 404);
}
$lockName = 'eoc_resume_patient_' . $patientId;
if (!eocResumeAcquireLock($lockName)) {
    eocResumeJson(['status' => 'error', 'message' => 'Another episode of care for this patient is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar validasi dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT * FROM episode_of_care WHERE episodeOfCareId = :id FOR UPDATE');
    $lock->execute([':id' => $episodeOfCareId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        eocResumeReleaseLock($lockName);
        eocResumeJson(['status' => 'error', 'message' => 'The episode of care was not found.'], 404);
    }

    try {
        $data = eocResumeValidate($existing, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        eocResumeReleaseLock($lockName);
        eocResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    // Saat dikirim ke SATUSEHAT, ID lama dipertahankan agar resource diperbarui (PUT); bila belum ada, POST
    if ($sendSatusehat) {
        $data['satuSehatCode'] = trim((string) ($existing['satuSehatCode'] ?? '')) !== '' ? $existing['satuSehatCode'] : null;
    }

    $assignments = [];
    foreach (eocResumeWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $Conn->prepare(
        'UPDATE episode_of_care SET ' . implode(', ', $assignments) . ', updateAt = :updateAt, updateBy = :updateBy
         WHERE episodeOfCareId = :recordId'
    )->execute(eocResumeWritableParameters($data) + [
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':updateBy' => eocResumeAccountId(),
        ':recordId' => $episodeOfCareId,
    ]);

    // Kelengkapan data SATUSEHAT diperiksa sebelum disimpan; bila kurang, perubahan dibatalkan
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
    error_log('[EOC Resume update] ' . $exception->getMessage());
    eocResumeJson(['status' => 'error', 'message' => 'The episode of care could not be updated.'], 500);
}
eocResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila pengiriman gagal.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Episode Of Care');
    eocResumeJson(['status' => 'success', 'message' => 'Episode of care updated successfully.']);
}
try {
    $result = eocResumeSend($episodeOfCareId);
} catch (Throwable $exception) {
    error_log('[EOC Resume update SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Episode Of Care');
    eocResumeJson(['status' => 'success', 'message' => 'Episode of care updated and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Episode Of Care');
eocResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Episode of care updated, but sending to SATUSEHAT failed: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
