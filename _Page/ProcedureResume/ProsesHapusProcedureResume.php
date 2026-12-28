<?php
/**
 * ProsesHapusProcedureResume.php
 * Menghapus permanen tindakan beserta performernya (FK cascade). Bila sudah terkirim ke SATUSEHAT,
 * status resource Procedure lebih dulu diubah menjadi entered-in-error; bila gagal, penghapusan dibatalkan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Delete Procedure')) {
    procedureResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
procedureResumeRequireCsrf();

// ---------- Ambil Input ----------
$procedureId = procedureResumePostId('procedureId');
if ($procedureId < 1) {
    procedureResumeJson(['status' => 'error', 'message' => 'The procedure ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT satusehatCode FROM procedure_encounter WHERE procedureId = :id FOR UPDATE');
    $lock->execute([':id' => $procedureId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        procedureResumeJson(['status' => 'error', 'message' => 'The procedure was not found.'], 404);
    }

    // ---------- Ubah status resource SATUSEHAT menjadi entered-in-error (bila sudah terkirim) ----------
    $procedureCode = trim((string) ($existing['satusehatCode'] ?? ''));
    if ($procedureCode !== '') {
        $fail = static function (string $message, ?int $httpCode = null, string $response = '') use ($Conn): void {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            procedureResumeJson([
                'status'    => 'error',
                'message'   => 'The deletion was cancelled. ' . $message,
                'http_code' => $httpCode,
                'response'  => $response,
            ], 502);
        };
        try {
            $context = procedureResumeSatusehatContext();
            $path = '/' . rawurlencode($procedureCode);
            [$httpCode, $resource, $raw] = procedureResumeSatusehatRequest($context, 'GET', $path);
            if ($httpCode !== 200 || ($resource['resourceType'] ?? '') !== 'Procedure') {
                $fail('The Procedure resource could not be read: ' . procedureResumeErrorMessage($httpCode, $resource), $httpCode, procedureResumeRawResponse($resource, $raw));
            }
            $resource['status'] = 'entered-in-error';
            [$httpCode, $body, $raw] = procedureResumeSatusehatRequest($context, 'PUT', $path, $resource);
            if (($httpCode !== 200 && $httpCode !== 201) || ($body['status'] ?? '') !== 'entered-in-error') {
                $fail('The Procedure status could not be updated: ' . procedureResumeErrorMessage($httpCode, $body), $httpCode, procedureResumeRawResponse($body, $raw));
            }
        } catch (UnexpectedValueException $exception) {
            $fail($exception->getMessage());
        }
    }

    // ---------- Hapus data lokal (performer ikut terhapus) ----------
    $Conn->prepare('DELETE FROM procedure_performer WHERE procedureId = :id')->execute([':id' => $procedureId]);
    $Conn->prepare('DELETE FROM procedure_encounter WHERE procedureId = :id')->execute([':id' => $procedureId]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Procedure');
    procedureResumeJson([
        'status'  => 'success',
        'message' => $procedureCode !== ''
            ? 'Procedure deleted permanently. The SATUSEHAT Procedure status is now entered-in-error.'
            : 'Procedure deleted permanently.',
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Procedure Resume delete] ' . $exception->getMessage());
    procedureResumeJson(['status' => 'error', 'message' => 'The procedure could not be deleted.'], 500);
}
