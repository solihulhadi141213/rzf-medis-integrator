<?php
/**
 * ProsesEditMedicationStatementResume.php
 * Memproses perubahan medication statement (pasien dan kunjungan tetap, K4), mencatat waktu dan pengguna yang mengubah,
 * dan (opsional) mengirim ke SATUSEHAT: PUT bila ID sudah ada, POST bila belum.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationStatementResumeHasAccess('Edit Medication Statement')) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationStatementResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = medicationStatementResumePostId('id_medication_statement');
if ($recordId < 1) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The medication statement ID is invalid.'], 422);
}
$sendSatusehat = medicationStatementResumeInput('send_satusehat') === '1';

// ---------- Kunci per kunjungan (kunjungan diambil dari data tersimpan) ----------
try {
    $encounterStmt = $Conn->prepare('SELECT encounterId FROM medication_statement WHERE id_medication_statement = :id LIMIT 1');
    $encounterStmt->execute([':id' => $recordId]);
    $encounterId = (int) $encounterStmt->fetchColumn();
} catch (Throwable $exception) {
    error_log('[Medication Statement Resume update lookup] ' . $exception->getMessage());
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The medication statement could not be updated.'], 500);
}
if ($encounterId < 1) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The medication statement was not found.'], 404);
}
$lockName = 'medication_statement_resume_encounter_' . $encounterId;
if (!medicationStatementResumeAcquireLock($lockName)) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'Another medication statement for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar validasi dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT * FROM medication_statement WHERE id_medication_statement = :id FOR UPDATE');
    $lock->execute([':id' => $recordId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        medicationStatementResumeReleaseLock($lockName);
        medicationStatementResumeJson(['status' => 'error', 'message' => 'The medication statement was not found.'], 404);
    }

    try {
        $data = medicationStatementResumeValidate($existing, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        medicationStatementResumeReleaseLock($lockName);
        medicationStatementResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    // Saat dikirim ke SATUSEHAT, ID lama dipertahankan agar resource diperbarui (PUT); bila belum ada, POST
    if ($sendSatusehat) {
        $data['SatuSehatCode'] = trim((string) ($existing['SatuSehatCode'] ?? '')) !== '' ? $existing['SatuSehatCode'] : '';
    }

    $assignments = [];
    foreach (medicationStatementResumeWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $Conn->prepare(
        'UPDATE medication_statement SET ' . implode(', ', $assignments) . ', UpdateAt = :updateAt, UpdateBy = :updateBy
         WHERE id_medication_statement = :recordId'
    )->execute(medicationStatementResumeWritableParameters($data) + [
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':updateBy' => medicationStatementResumeAccountId(),
        ':recordId' => $recordId,
    ]);
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    medicationStatementResumeReleaseLock($lockName);
    error_log('[Medication Statement Resume update] ' . $exception->getMessage());
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The medication statement could not be updated.'], 500);
}
medicationStatementResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila data belum lengkap atau pengiriman gagal.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Medication Statement');
    medicationStatementResumeJson(['status' => 'success', 'message' => 'Medication statement updated successfully.']);
}
try {
    $result = medicationStatementResumeSend($recordId);
} catch (Throwable $exception) {
    error_log('[Medication Statement Resume update SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Medication Statement');
    medicationStatementResumeJson(['status' => 'success', 'message' => 'Medication statement updated and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Medication Statement');
medicationStatementResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Medication statement updated, but it was not sent to SATUSEHAT: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
