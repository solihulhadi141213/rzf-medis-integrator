<?php
/**
 * ProsesTambahConditionResume.php
 * Memproses penambahan diagnosis pasien (validasi wajib, format, duplikat harian), lalu (opsional)
 * mengirimnya ke resource Condition SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('Create Condition')) {
    conditionJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
conditionRequireCsrf();

$sendSatusehat = conditionInput('send_satusehat') === '1';

// ---------- Ambil dan Validasi Input ----------
try {
    $data = conditionValidate(null, $sendSatusehat);
} catch (InvalidArgumentException $exception) {
    conditionJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('[Condition Resume create validate] ' . $exception->getMessage());
    conditionJson(['status' => 'error', 'message' => 'The diagnosis could not be validated.'], 500);
}

// ---------- Kunci per kunjungan selama cek duplikat dan penyimpanan ----------
$lockName = 'condition_resume_encounter_' . $data['encounterId'];
if (!conditionAcquireLock($lockName)) {
    conditionJson(['status' => 'error', 'message' => 'Another diagnosis for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
$diagnosisId = 0;
try {
    $now = gmdate('Y-m-d H:i:s'); // waktu diagnosis = waktu pencatatan (UTC)
    $duplicate = conditionFindDuplicate($data, $now);
    if ($duplicate) {
        conditionReleaseLock($lockName);
        conditionJson(['status' => 'error', 'message' => conditionDuplicateMessage($duplicate, $data)], 409);
    }

    $Conn->beginTransaction();
    $columns = conditionWritableColumns();
    $accountId = conditionAccountId();
    $Conn->prepare(
        'INSERT INTO diagnosis (' . implode(', ', $columns) . ', createAt, updateAt, createBy, updateBy)
         VALUES (:' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    )->execute(conditionWritableParameters($data) + [
        ':createAt' => $now,
        ':updateAt' => $now,
        ':createBy' => $accountId,
        ':updateBy' => $accountId,
    ]);
    $diagnosisId = (int) $Conn->lastInsertId();

    // Kelengkapan data SATUSEHAT diperiksa sebelum disimpan; bila kurang, seluruh proses dibatalkan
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
    error_log('[Condition Resume create] ' . $exception->getMessage());
    conditionJson(['status' => 'error', 'message' => 'The diagnosis could not be saved.'], 500);
}
conditionReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila pengiriman gagal; pengguna dapat mengirim ulang melalui badge Kirim atau form edit.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Condition');
    conditionJson(['status' => 'success', 'message' => 'Diagnosis saved successfully.']);
}
try {
    $result = conditionSend($diagnosisId);
} catch (Throwable $exception) {
    error_log('[Condition Resume create SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Condition');
    conditionJson(['status' => 'success', 'message' => 'Diagnosis saved and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Condition');
conditionJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Diagnosis saved, but sending to SATUSEHAT failed: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
