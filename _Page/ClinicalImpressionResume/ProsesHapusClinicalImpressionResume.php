<?php
/**
 * ProsesHapusClinicalImpressionResume.php
 * Menghapus permanen clinical impression. Bila sudah terkirim ke SATUSEHAT, status resource ClinicalImpression lebih dulu
 * diubah menjadi entered-in-error (investigasi ikut terhapus melalui relasi CASCADE); bila gagal, penghapusan dibatalkan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionResumeHasAccess('Hapus Clinical Impression Resume')) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
clinicalImpressionResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = clinicalImpressionResumePostId('id_clinical_impression');
if ($recordId < 1) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The clinical impression ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT SatuSehatCode FROM clinical_impression WHERE id_clinical_impression = :id FOR UPDATE');
    $lock->execute([':id' => $recordId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The clinical impression was not found.'], 404);
    }

    // ---------- Ubah status resource SATUSEHAT menjadi entered-in-error (bila sudah terkirim) ----------
    $satusehatId = trim((string) ($existing['SatuSehatCode'] ?? ''));
    if ($satusehatId !== '') {
        $fail = static function (string $message, ?int $httpCode = null, string $response = '') use ($Conn): void {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            clinicalImpressionResumeJson([
                'status'    => 'error',
                'message'   => 'The deletion was cancelled. ' . $message,
                'http_code' => $httpCode,
                'response'  => $response,
            ], 502);
        };
        try {
            $context = clinicalImpressionResumeSatusehatContext();
            $path = '/' . rawurlencode($satusehatId);
            [$httpCode, $resource, $raw] = clinicalImpressionResumeSatusehatRequest($context, 'GET', $path);
            if ($httpCode !== 200 || ($resource['resourceType'] ?? '') !== 'ClinicalImpression') {
                $fail('The ClinicalImpression resource could not be read: ' . clinicalImpressionResumeErrorMessage($httpCode, $resource), $httpCode, clinicalImpressionResumeRawResponse($resource, $raw));
            }
            $resource['status'] = 'entered-in-error';
            [$httpCode, $body, $raw] = clinicalImpressionResumeSatusehatRequest($context, 'PUT', $path, $resource);
            if (($httpCode !== 200 && $httpCode !== 201) || ($body['status'] ?? '') !== 'entered-in-error') {
                $fail('The ClinicalImpression status could not be updated: ' . clinicalImpressionResumeErrorMessage($httpCode, $body), $httpCode, clinicalImpressionResumeRawResponse($body, $raw));
            }
        } catch (UnexpectedValueException $exception) {
            $fail($exception->getMessage());
        }
    }

    // ---------- Hapus data lokal ----------
    $Conn->prepare('DELETE FROM clinical_impression WHERE id_clinical_impression = :id')->execute([':id' => $recordId]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Hapus Clinical Impression Resume');
    clinicalImpressionResumeJson([
        'status'  => 'success',
        'message' => $satusehatId !== ''
            ? 'Clinical impression deleted permanently. The SATUSEHAT ClinicalImpression status is now entered-in-error.'
            : 'Clinical impression deleted permanently.',
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Clinical Impression Resume delete] ' . $exception->getMessage());
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The clinical impression could not be deleted.'], 500);
}
