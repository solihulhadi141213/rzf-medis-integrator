<?php
/**
 * ProsesHapusCarePlanResume.php
 * Menghapus permanen rencana perawatan. Bila sudah terkirim ke SATUSEHAT, status resource CarePlan lebih dulu
 * diubah menjadi entered-in-error (K12); bila gagal, penghapusan dibatalkan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanResumeHasAccess('Delete Care Plan')) {
    carePlanResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
carePlanResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = carePlanResumePostId('CarePlanId');
if ($recordId < 1) {
    carePlanResumeJson(['status' => 'error', 'message' => 'The care plan ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT SatuSehatCode FROM care_plan WHERE CarePlanId = :id FOR UPDATE');
    $lock->execute([':id' => $recordId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        carePlanResumeJson(['status' => 'error', 'message' => 'The care plan was not found.'], 404);
    }

    // ---------- Ubah status resource SATUSEHAT menjadi entered-in-error (bila sudah terkirim) ----------
    $carePlanId = trim((string) ($existing['SatuSehatCode'] ?? ''));
    if ($carePlanId !== '') {
        $fail = static function (string $message, ?int $httpCode = null, string $response = '') use ($Conn): void {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            carePlanResumeJson([
                'status'    => 'error',
                'message'   => 'The deletion was cancelled. ' . $message,
                'http_code' => $httpCode,
                'response'  => $response,
            ], 502);
        };
        try {
            $context = carePlanResumeSatusehatContext();
            $path = '/' . rawurlencode($carePlanId);
            [$httpCode, $resource, $raw] = carePlanResumeSatusehatRequest($context, 'GET', $path);
            if ($httpCode !== 200 || ($resource['resourceType'] ?? '') !== 'CarePlan') {
                $fail('The CarePlan resource could not be read: ' . carePlanResumeErrorMessage($httpCode, $resource), $httpCode, carePlanResumeRawResponse($resource, $raw));
            }
            $resource['status'] = 'entered-in-error';
            [$httpCode, $body, $raw] = carePlanResumeSatusehatRequest($context, 'PUT', $path, $resource);
            if (($httpCode !== 200 && $httpCode !== 201) || ($body['status'] ?? '') !== 'entered-in-error') {
                $fail('The CarePlan status could not be updated: ' . carePlanResumeErrorMessage($httpCode, $body), $httpCode, carePlanResumeRawResponse($body, $raw));
            }
        } catch (UnexpectedValueException $exception) {
            $fail($exception->getMessage());
        }
    }

    // ---------- Hapus data lokal ----------
    $Conn->prepare('DELETE FROM care_plan WHERE CarePlanId = :id')->execute([':id' => $recordId]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Care Plan');
    carePlanResumeJson([
        'status'  => 'success',
        'message' => $carePlanId !== ''
            ? 'Care plan deleted permanently. The SATUSEHAT CarePlan status is now entered-in-error.'
            : 'Care plan deleted permanently.',
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Care Plan Resume delete] ' . $exception->getMessage());
    carePlanResumeJson(['status' => 'error', 'message' => 'The care plan could not be deleted.'], 500);
}
