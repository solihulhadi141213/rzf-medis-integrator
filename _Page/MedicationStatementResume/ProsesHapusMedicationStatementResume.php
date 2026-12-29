<?php
/**
 * ProsesHapusMedicationStatementResume.php
 * Menghapus permanen medication statement. Bila sudah terkirim ke SATUSEHAT, status resource MedicationStatement lebih dulu
 * diubah menjadi entered-in-error; bila gagal, penghapusan dibatalkan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationStatementResumeHasAccess('Hapus Medication Statement')) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationStatementResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = medicationStatementResumePostId('id_medication_statement');
if ($recordId < 1) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The medication statement ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT SatuSehatCode FROM medication_statement WHERE id_medication_statement = :id FOR UPDATE');
    $lock->execute([':id' => $recordId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        medicationStatementResumeJson(['status' => 'error', 'message' => 'The medication statement was not found.'], 404);
    }

    // ---------- Ubah status resource SATUSEHAT menjadi entered-in-error (bila sudah terkirim) ----------
    $satusehatId = trim((string) ($existing['SatuSehatCode'] ?? ''));
    if ($satusehatId !== '') {
        $fail = static function (string $message, ?int $httpCode = null, string $response = '') use ($Conn): void {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            medicationStatementResumeJson([
                'status'    => 'error',
                'message'   => 'The deletion was cancelled. ' . $message,
                'http_code' => $httpCode,
                'response'  => $response,
            ], 502);
        };
        try {
            $context = medicationStatementResumeSatusehatContext();
            $path = '/' . rawurlencode($satusehatId);
            [$httpCode, $resource, $raw] = medicationStatementResumeSatusehatRequest($context, 'GET', $path);
            if ($httpCode !== 200 || ($resource['resourceType'] ?? '') !== 'MedicationStatement') {
                $fail('The MedicationStatement resource could not be read: ' . medicationStatementResumeErrorMessage($httpCode, $resource), $httpCode, medicationStatementResumeRawResponse($resource, $raw));
            }
            $resource['status'] = 'entered-in-error';
            [$httpCode, $body, $raw] = medicationStatementResumeSatusehatRequest($context, 'PUT', $path, $resource);
            if (($httpCode !== 200 && $httpCode !== 201) || ($body['status'] ?? '') !== 'entered-in-error') {
                $fail('The MedicationStatement status could not be updated: ' . medicationStatementResumeErrorMessage($httpCode, $body), $httpCode, medicationStatementResumeRawResponse($body, $raw));
            }
        } catch (UnexpectedValueException $exception) {
            $fail($exception->getMessage());
        }
    }

    // ---------- Hapus data lokal ----------
    $Conn->prepare('DELETE FROM medication_statement WHERE id_medication_statement = :id')->execute([':id' => $recordId]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Hapus Medication Statement');
    medicationStatementResumeJson([
        'status'  => 'success',
        'message' => $satusehatId !== ''
            ? 'Medication statement deleted permanently. The SATUSEHAT MedicationStatement status is now entered-in-error.'
            : 'Medication statement deleted permanently.',
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Medication Statement Resume delete] ' . $exception->getMessage());
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The medication statement could not be deleted.'], 500);
}
