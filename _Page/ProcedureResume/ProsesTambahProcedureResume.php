<?php
/**
 * ProsesTambahProcedureResume.php
 * Memproses penambahan tindakan beserta performer awal (validasi wajib, format, duplikat), lalu (opsional)
 * mengirimnya ke resource Procedure SATUSEHAT. Seluruh isian di bawah izin Create Procedure (K13).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Create Procedure')) {
    procedureResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
procedureResumeRequireCsrf();

$sendSatusehat = procedureResumeInput('send_satusehat') === '1';

// ---------- Ambil dan Validasi Input ----------
try {
    $data = procedureResumeValidate(null, $sendSatusehat);
    $performers = procedureResumeValidatePerformerRows();
} catch (InvalidArgumentException $exception) {
    procedureResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('[Procedure Resume create validate] ' . $exception->getMessage());
    procedureResumeJson(['status' => 'error', 'message' => 'The procedure could not be validated.'], 500);
}

// ---------- Kunci per kunjungan selama cek duplikat dan penyimpanan ----------
$lockName = 'procedure_resume_encounter_' . $data['encounterId'];
if (!procedureResumeAcquireLock($lockName)) {
    procedureResumeJson(['status' => 'error', 'message' => 'Another procedure for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
$procedureId = 0;
try {
    $duplicate = procedureResumeFindDuplicate($data);
    if ($duplicate) {
        procedureResumeReleaseLock($lockName);
        procedureResumeJson(['status' => 'error', 'message' => procedureResumeDuplicateMessage($duplicate)], 409);
    }

    $Conn->beginTransaction();
    $now = gmdate('Y-m-d H:i:s');
    $columns = procedureResumeWritableColumns();
    $accountId = procedureResumeAccountId();
    $Conn->prepare(
        'INSERT INTO procedure_encounter (' . implode(', ', $columns) . ', createAt, updateAt, createBy, updateBy)
         VALUES (:' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    )->execute(procedureResumeWritableParameters($data) + [
        ':createAt' => $now,
        ':updateAt' => $now,
        ':createBy' => $accountId,
        ':updateBy' => $accountId,
    ]);
    $procedureId = (int) $Conn->lastInsertId();
    foreach ($performers as $performer) {
        procedureResumeInsertPerformer($procedureId, $performer);
    }

    // Kelengkapan data SATUSEHAT diperiksa sebelum disimpan; bila kurang, seluruh proses dibatalkan
    if ($sendSatusehat) {
        $missing = procedureResumeMissing(procedureResumeGetRecord($procedureId) ?? [], procedureResumePerformers($procedureId));
        if ($missing) {
            $Conn->rollBack();
            procedureResumeReleaseLock($lockName);
            procedureResumeJson([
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
    procedureResumeReleaseLock($lockName);
    error_log('[Procedure Resume create] ' . $exception->getMessage());
    procedureResumeJson(['status' => 'error', 'message' => 'The procedure could not be saved.'], 500);
}
procedureResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila pengiriman gagal; pengguna dapat mengirim ulang melalui badge Kirim atau form edit.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Procedure');
    procedureResumeJson(['status' => 'success', 'message' => 'Procedure saved successfully.']);
}
try {
    $result = procedureResumeSend($procedureId);
} catch (Throwable $exception) {
    error_log('[Procedure Resume create SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Procedure');
    procedureResumeJson(['status' => 'success', 'message' => 'Procedure saved and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Procedure');
procedureResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Procedure saved, but sending to SATUSEHAT failed: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
