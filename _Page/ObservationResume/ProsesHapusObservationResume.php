<?php
/**
 * ProsesHapusObservationResume.php
 * Menghapus permanen hasil pemeriksaan. Bila sudah terkirim ke SATUSEHAT, status resource Observation
 * lebih dulu diubah menjadi entered-in-error; bila gagal, penghapusan dibatalkan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Hapus Observation Resume')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationResumeRequireCsrf();

// ---------- Ambil Input ----------
$observationResumeId = observationPostId('observationResumeId');
if ($observationResumeId < 1) {
    observationJson(['status' => 'error', 'message' => 'The observation result ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT satuSehatCode FROM observation_result WHERE observationResumeId = :id FOR UPDATE');
    $lock->execute([':id' => $observationResumeId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        observationJson(['status' => 'error', 'message' => 'The observation result was not found.'], 404);
    }

    // ---------- Ubah status resource SATUSEHAT menjadi entered-in-error (bila sudah terkirim) ----------
    $satusehatCode = trim((string) ($existing['satuSehatCode'] ?? ''));
    if ($satusehatCode !== '') {
        $fail = static function (string $message, ?int $httpCode = null, string $response = '') use ($Conn): void {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            observationJson([
                'status'    => 'error',
                'message'   => 'The deletion was cancelled. ' . $message,
                'http_code' => $httpCode,
                'response'  => $response,
            ], 502);
        };
        try {
            $context = observationResumeSatusehatContext();
            $path = '/' . rawurlencode($satusehatCode);
            [$httpCode, $resource, $raw] = observationResumeSatusehatRequest($context, 'GET', $path);
            if ($httpCode !== 200 || ($resource['resourceType'] ?? '') !== 'Observation') {
                $fail('The Observation resource could not be read: ' . observationResumeErrorMessage($httpCode, $resource), $httpCode, observationResumeRawResponse($resource, $raw));
            }
            $resource['status'] = 'entered-in-error';
            [$httpCode, $body, $raw] = observationResumeSatusehatRequest($context, 'PUT', $path, $resource);
            if (($httpCode !== 200 && $httpCode !== 201) || ($body['status'] ?? '') !== 'entered-in-error') {
                $fail('The Observation status could not be updated: ' . observationResumeErrorMessage($httpCode, $body), $httpCode, observationResumeRawResponse($body, $raw));
            }
        } catch (UnexpectedValueException $exception) {
            $fail($exception->getMessage());
        }
    }

    // ---------- Hapus data lokal ----------
    $Conn->prepare('DELETE FROM observation_result WHERE observationResumeId = :id')->execute([':id' => $observationResumeId]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Hapus Observation Resume');
    observationJson([
        'status'  => 'success',
        'message' => $satusehatCode !== ''
            ? 'Observation result deleted permanently. The SATUSEHAT Observation status is now entered-in-error.'
            : 'Observation result deleted permanently.',
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Observation Resume delete] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The observation result could not be deleted.'], 500);
}
