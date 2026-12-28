<?php
/**
 * ProsesEditCarePlanResume.php
 * Memproses perubahan rencana perawatan (pasien dan kunjungan tetap, K8), mencatat waktu dan pengguna yang mengubah,
 * dan (opsional) mengirim ke SATUSEHAT: PUT bila ID sudah ada, POST bila belum (K10).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanResumeHasAccess('Update Care Plan')) {
    carePlanResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
carePlanResumeRequireCsrf();

// ---------- Ambil Input ----------
$carePlanId = carePlanResumePostId('CarePlanId');
if ($carePlanId < 1) {
    carePlanResumeJson(['status' => 'error', 'message' => 'The care plan ID is invalid.'], 422);
}
$sendSatusehat = carePlanResumeInput('send_satusehat') === '1';

// ---------- Kunci per kunjungan (kunjungan diambil dari data tersimpan) ----------
try {
    $encounterStmt = $Conn->prepare('SELECT encounterId FROM care_plan WHERE CarePlanId = :id LIMIT 1');
    $encounterStmt->execute([':id' => $carePlanId]);
    $encounterId = (int) $encounterStmt->fetchColumn();
} catch (Throwable $exception) {
    error_log('[Care Plan Resume update lookup] ' . $exception->getMessage());
    carePlanResumeJson(['status' => 'error', 'message' => 'The care plan could not be updated.'], 500);
}
if ($encounterId < 1) {
    carePlanResumeJson(['status' => 'error', 'message' => 'The care plan was not found.'], 404);
}
$lockName = 'care_plan_resume_encounter_' . $encounterId;
if (!carePlanResumeAcquireLock($lockName)) {
    carePlanResumeJson(['status' => 'error', 'message' => 'Another care plan for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar validasi dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT * FROM care_plan WHERE CarePlanId = :id FOR UPDATE');
    $lock->execute([':id' => $carePlanId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        carePlanResumeReleaseLock($lockName);
        carePlanResumeJson(['status' => 'error', 'message' => 'The care plan was not found.'], 404);
    }

    try {
        $data = carePlanResumeValidate($existing, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        carePlanResumeReleaseLock($lockName);
        carePlanResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    // Saat dikirim ke SATUSEHAT, ID lama dipertahankan agar resource diperbarui (PUT); bila belum ada, POST
    if ($sendSatusehat) {
        $data['SatuSehatCode'] = trim((string) ($existing['SatuSehatCode'] ?? '')) !== '' ? $existing['SatuSehatCode'] : null;
    }

    $assignments = [];
    foreach (carePlanResumeWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $Conn->prepare(
        'UPDATE care_plan SET ' . implode(', ', $assignments) . ', updateAt = :updateAt, updateBy = :updateBy
         WHERE CarePlanId = :recordId'
    )->execute(carePlanResumeWritableParameters($data) + [
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':updateBy' => carePlanResumeAccountId(),
        ':recordId' => $carePlanId,
    ]);
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    carePlanResumeReleaseLock($lockName);
    error_log('[Care Plan Resume update] ' . $exception->getMessage());
    carePlanResumeJson(['status' => 'error', 'message' => 'The care plan could not be updated.'], 500);
}
carePlanResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila data belum lengkap atau pengiriman gagal.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Care Plan');
    carePlanResumeJson(['status' => 'success', 'message' => 'Care plan updated successfully.']);
}
try {
    $result = carePlanResumeSend($carePlanId);
} catch (Throwable $exception) {
    error_log('[Care Plan Resume update SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Care Plan');
    carePlanResumeJson(['status' => 'success', 'message' => 'Care plan updated and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Care Plan');
carePlanResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Care plan updated, but it was not sent to SATUSEHAT: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
