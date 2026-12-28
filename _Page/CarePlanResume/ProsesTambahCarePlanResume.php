<?php
/**
 * ProsesTambahCarePlanResume.php
 * Memproses penambahan rencana perawatan (validasi wajib, format, duplikat), membuat CarePlanCode otomatis (K6),
 * lalu (opsional) mengirimnya ke resource CarePlan SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanResumeHasAccess('Create Care Plan')) {
    carePlanResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
carePlanResumeRequireCsrf();

$sendSatusehat = carePlanResumeInput('send_satusehat') === '1';
$encounterId = carePlanResumePostId('encounterId');
if ($encounterId < 1) {
    carePlanResumeJson(['status' => 'error', 'message' => 'Visit is required.'], 422);
}

// ---------- Kunci per kunjungan selama validasi duplikat dan penyimpanan ----------
$lockName = 'care_plan_resume_encounter_' . $encounterId;
if (!carePlanResumeAcquireLock($lockName)) {
    carePlanResumeJson(['status' => 'error', 'message' => 'Another care plan for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
$carePlanId = 0;
try {
    $Conn->beginTransaction();
    try {
        $data = carePlanResumeValidate(null, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        carePlanResumeReleaseLock($lockName);
        carePlanResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    $columns = carePlanResumeWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $Conn->prepare(
        'INSERT INTO care_plan (CarePlanCode, ' . implode(', ', $columns) . ', createAt, updateAt, createBy, updateBy)
         VALUES (:CarePlanCode, :' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    )->execute(carePlanResumeWritableParameters($data) + [
        ':CarePlanCode' => carePlanResumeGenerateCode(),
        ':createAt'     => $now,
        ':updateAt'     => $now,
        ':createBy'     => carePlanResumeAccountId(),
        ':updateBy'     => carePlanResumeAccountId(),
    ]);
    $carePlanId = (int) $Conn->lastInsertId();
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    carePlanResumeReleaseLock($lockName);
    error_log('[Care Plan Resume create] ' . $exception->getMessage());
    carePlanResumeJson(['status' => 'error', 'message' => 'The care plan could not be saved.'], 500);
}
carePlanResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila data belum lengkap atau pengiriman gagal; pengguna dapat mengirim ulang
// melalui badge Kirim atau form edit (bagian F rencana).
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Care Plan');
    carePlanResumeJson(['status' => 'success', 'message' => 'Care plan saved successfully.']);
}
try {
    $result = carePlanResumeSend($carePlanId);
} catch (Throwable $exception) {
    error_log('[Care Plan Resume create SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Care Plan');
    carePlanResumeJson(['status' => 'success', 'message' => 'Care plan saved and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Care Plan');
carePlanResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Care plan saved, but it was not sent to SATUSEHAT: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
