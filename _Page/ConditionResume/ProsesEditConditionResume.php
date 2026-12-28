<?php
/**
 * ProsesEditConditionResume.php
 * Memproses perubahan diagnosis (pasien dan kunjungan tetap), mencatat waktu dan pengguna yang mengubah,
 * dan (opsional) mengirim/memperbarui resource Condition SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('Update Condition')) {
    conditionJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
conditionRequireCsrf();

// ---------- Ambil Input ----------
$diagnosisId = conditionPostId('diagnosisId');
if ($diagnosisId < 1) {
    conditionJson(['status' => 'error', 'message' => 'The diagnosis ID is invalid.'], 422);
}
$sendSatusehat = conditionInput('send_satusehat') === '1';

// ---------- Kunci per kunjungan (kunjungan diambil dari data tersimpan) ----------
try {
    $encounterStmt = $Conn->prepare('SELECT encounterId FROM diagnosis WHERE diagnosisId = :id LIMIT 1');
    $encounterStmt->execute([':id' => $diagnosisId]);
    $encounterId = (int) $encounterStmt->fetchColumn();
} catch (Throwable $exception) {
    error_log('[Condition Resume update lookup] ' . $exception->getMessage());
    conditionJson(['status' => 'error', 'message' => 'The diagnosis could not be updated.'], 500);
}
if ($encounterId < 1) {
    conditionJson(['status' => 'error', 'message' => 'The diagnosis was not found.'], 404);
}
$lockName = 'condition_resume_encounter_' . $encounterId;
if (!conditionAcquireLock($lockName)) {
    conditionJson(['status' => 'error', 'message' => 'Another diagnosis for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar validasi dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT * FROM diagnosis WHERE diagnosisId = :id FOR UPDATE');
    $lock->execute([':id' => $diagnosisId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        conditionReleaseLock($lockName);
        conditionJson(['status' => 'error', 'message' => 'The diagnosis was not found.'], 404);
    }

    try {
        $data = conditionValidate($existing, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        conditionReleaseLock($lockName);
        conditionJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    // Duplikat dinilai pada hari pencatatan asli (createAt tidak berubah saat edit)
    $duplicate = conditionFindDuplicate($data, (string) $existing['createAt'], $diagnosisId);
    if ($duplicate) {
        $Conn->rollBack();
        conditionReleaseLock($lockName);
        conditionJson(['status' => 'error', 'message' => conditionDuplicateMessage($duplicate, $data)], 409);
    }

    // Saat dikirim ke SATUSEHAT, ID Condition lama dipertahankan agar resource diperbarui (PUT)
    if ($sendSatusehat) {
        $data['idCondition'] = trim((string) ($existing['idCondition'] ?? '')) !== '' ? $existing['idCondition'] : null;
    }

    $assignments = [];
    foreach (conditionWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $Conn->prepare(
        'UPDATE diagnosis SET ' . implode(', ', $assignments) . ', updateAt = :updateAt, updateBy = :updateBy
         WHERE diagnosisId = :diagnosisId'
    )->execute(conditionWritableParameters($data) + [
        ':updateAt'    => gmdate('Y-m-d H:i:s'),
        ':updateBy'    => conditionAccountId(),
        ':diagnosisId' => $diagnosisId,
    ]);

    // Kelengkapan data SATUSEHAT diperiksa sebelum disimpan; bila kurang, perubahan dibatalkan
    if ($sendSatusehat) {
        $missing = conditionMissing(conditionGetRecord($diagnosisId) ?? []);
        if ($missing) {
            $Conn->rollBack();
            conditionReleaseLock($lockName);
            conditionJson([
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
    conditionReleaseLock($lockName);
    error_log('[Condition Resume update] ' . $exception->getMessage());
    conditionJson(['status' => 'error', 'message' => 'The diagnosis could not be updated.'], 500);
}
conditionReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila pengiriman gagal.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Condition');
    conditionJson(['status' => 'success', 'message' => 'Diagnosis updated successfully.']);
}
try {
    $result = conditionSend($diagnosisId);
} catch (Throwable $exception) {
    error_log('[Condition Resume update SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Condition');
    conditionJson(['status' => 'success', 'message' => 'Diagnosis updated and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Condition');
conditionJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Diagnosis updated, but sending to SATUSEHAT failed: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
