<?php
/**
 * ProsesTambahMedicationStatementResume.php
 * Memproses penambahan medication statement (validasi wajib, format, duplikat), membuat MedicationStatementCode (UUID) otomatis (K8),
 * lalu (opsional) mengirimnya ke resource MedicationStatement SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationStatementResumeHasAccess('Tambah Medication Statement')) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationStatementResumeRequireCsrf();

$sendSatusehat = medicationStatementResumeInput('send_satusehat') === '1';
$encounterId = medicationStatementResumePostId('encounterId');
if ($encounterId < 1) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'Visit is required.'], 422);
}

// ---------- Kunci per kunjungan selama validasi duplikat dan penyimpanan ----------
$lockName = 'medication_statement_resume_encounter_' . $encounterId;
if (!medicationStatementResumeAcquireLock($lockName)) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'Another medication statement for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
$recordId = 0;
try {
    $Conn->beginTransaction();
    try {
        $data = medicationStatementResumeValidate(null, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        medicationStatementResumeReleaseLock($lockName);
        medicationStatementResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    $columns = medicationStatementResumeWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $Conn->prepare(
        'INSERT INTO medication_statement (MedicationStatementCode, ' . implode(', ', $columns) . ', CreateAt, UpdateAt, CreateBy, UpdateBy)
         VALUES (:MedicationStatementCode, :' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    )->execute(medicationStatementResumeWritableParameters($data) + [
        ':MedicationStatementCode' => medicationStatementResumeGenerateCode(),
        ':createAt'                => $now,
        ':updateAt'                => $now,
        ':createBy'                => medicationStatementResumeAccountId(),
        ':updateBy'                => medicationStatementResumeAccountId(),
    ]);
    $recordId = (int) $Conn->lastInsertId();
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    medicationStatementResumeReleaseLock($lockName);
    error_log('[Medication Statement Resume create] ' . $exception->getMessage());
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The medication statement could not be saved.'], 500);
}
medicationStatementResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila data belum lengkap atau pengiriman gagal; pengguna dapat mengirim ulang
// melalui badge Kirim atau form edit (bagian F rencana).
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Medication Statement');
    medicationStatementResumeJson(['status' => 'success', 'message' => 'Medication statement saved successfully.']);
}
try {
    $result = medicationStatementResumeSend($recordId);
} catch (Throwable $exception) {
    error_log('[Medication Statement Resume create SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Medication Statement');
    medicationStatementResumeJson(['status' => 'success', 'message' => 'Medication statement saved and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Medication Statement');
medicationStatementResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Medication statement saved, but it was not sent to SATUSEHAT: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
