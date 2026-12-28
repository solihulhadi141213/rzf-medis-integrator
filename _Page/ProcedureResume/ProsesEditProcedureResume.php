<?php
/**
 * ProsesEditProcedureResume.php
 * Memproses perubahan tindakan (pasien, kunjungan, dan performer tetap), mencatat waktu dan pengguna
 * yang mengubah, dan (opsional) mengirim/memperbarui resource Procedure SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Update Procedure')) {
    procedureResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
procedureResumeRequireCsrf();

// ---------- Ambil Input ----------
$procedureId = procedureResumePostId('procedureId');
if ($procedureId < 1) {
    procedureResumeJson(['status' => 'error', 'message' => 'The procedure ID is invalid.'], 422);
}
$sendSatusehat = procedureResumeInput('send_satusehat') === '1';

// ---------- Kunci per kunjungan (kunjungan diambil dari data tersimpan) ----------
try {
    $encounterStmt = $Conn->prepare('SELECT encounterId FROM procedure_encounter WHERE procedureId = :id LIMIT 1');
    $encounterStmt->execute([':id' => $procedureId]);
    $encounterId = (int) $encounterStmt->fetchColumn();
} catch (Throwable $exception) {
    error_log('[Procedure Resume update lookup] ' . $exception->getMessage());
    procedureResumeJson(['status' => 'error', 'message' => 'The procedure could not be updated.'], 500);
}
if ($encounterId < 1) {
    procedureResumeJson(['status' => 'error', 'message' => 'The procedure was not found.'], 404);
}
$lockName = 'procedure_resume_encounter_' . $encounterId;
if (!procedureResumeAcquireLock($lockName)) {
    procedureResumeJson(['status' => 'error', 'message' => 'Another procedure for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar validasi dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT * FROM procedure_encounter WHERE procedureId = :id FOR UPDATE');
    $lock->execute([':id' => $procedureId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        procedureResumeReleaseLock($lockName);
        procedureResumeJson(['status' => 'error', 'message' => 'The procedure was not found.'], 404);
    }

    try {
        $data = procedureResumeValidate($existing, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        procedureResumeReleaseLock($lockName);
        procedureResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    $duplicate = procedureResumeFindDuplicate($data, $procedureId);
    if ($duplicate) {
        $Conn->rollBack();
        procedureResumeReleaseLock($lockName);
        procedureResumeJson(['status' => 'error', 'message' => procedureResumeDuplicateMessage($duplicate)], 409);
    }

    // Saat dikirim ke SATUSEHAT, ID Procedure lama dipertahankan agar resource diperbarui (PUT)
    if ($sendSatusehat) {
        $data['satusehatCode'] = trim((string) ($existing['satusehatCode'] ?? '')) !== '' ? $existing['satusehatCode'] : null;
    }

    $assignments = [];
    foreach (procedureResumeWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $Conn->prepare(
        'UPDATE procedure_encounter SET ' . implode(', ', $assignments) . ', updateAt = :updateAt, updateBy = :updateBy
         WHERE procedureId = :procedureId'
    )->execute(procedureResumeWritableParameters($data) + [
        ':updateAt'    => gmdate('Y-m-d H:i:s'),
        ':updateBy'    => procedureResumeAccountId(),
        ':procedureId' => $procedureId,
    ]);

    // Kelengkapan data SATUSEHAT diperiksa sebelum disimpan; bila kurang, perubahan dibatalkan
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
    error_log('[Procedure Resume update] ' . $exception->getMessage());
    procedureResumeJson(['status' => 'error', 'message' => 'The procedure could not be updated.'], 500);
}
procedureResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila pengiriman gagal.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Procedure');
    procedureResumeJson(['status' => 'success', 'message' => 'Procedure updated successfully.']);
}
try {
    $result = procedureResumeSend($procedureId);
} catch (Throwable $exception) {
    error_log('[Procedure Resume update SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Procedure');
    procedureResumeJson(['status' => 'success', 'message' => 'Procedure updated and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Procedure');
procedureResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Procedure updated, but sending to SATUSEHAT failed: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
