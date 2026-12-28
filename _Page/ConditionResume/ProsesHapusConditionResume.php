<?php
/**
 * ProsesHapusConditionResume.php
 * Menghapus permanen diagnosis. Ditolak bila masih dipakai fitur lain (Episode Perawatan).
 * Bila sudah terkirim ke SATUSEHAT, verificationStatus resource Condition lebih dulu diubah menjadi
 * entered-in-error; bila gagal, penghapusan dibatalkan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('Delete Condition')) {
    conditionJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
conditionRequireCsrf();

// ---------- Ambil Input ----------
$diagnosisId = conditionPostId('diagnosisId');
if ($diagnosisId < 1) {
    conditionJson(['status' => 'error', 'message' => 'The diagnosis ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT idCondition FROM diagnosis WHERE diagnosisId = :id FOR UPDATE');
    $lock->execute([':id' => $diagnosisId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        conditionJson(['status' => 'error', 'message' => 'The diagnosis was not found.'], 404);
    }

    // ---------- Tolak bila masih dipakai fitur lain ----------
    $episodes = conditionLinkedEpisodes($diagnosisId, true);
    if ($episodes) {
        $Conn->rollBack();
        conditionJson([
            'status'  => 'error',
            'message' => 'The diagnosis cannot be deleted because it is still used by:',
            'missing' => array_map('conditionEpisodeText', $episodes),
        ], 409);
    }

    // ---------- Ubah verificationStatus resource SATUSEHAT menjadi entered-in-error (bila sudah terkirim) ----------
    $conditionId = trim((string) ($existing['idCondition'] ?? ''));
    if ($conditionId !== '') {
        $fail = static function (string $message, ?int $httpCode = null, string $response = '') use ($Conn): void {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            conditionJson([
                'status'    => 'error',
                'message'   => 'The deletion was cancelled. ' . $message,
                'http_code' => $httpCode,
                'response'  => $response,
            ], 502);
        };
        try {
            $context = conditionSatusehatContext();
            $path = '/' . rawurlencode($conditionId);
            [$httpCode, $resource, $raw] = conditionSatusehatRequest($context, 'GET', $path);
            if ($httpCode !== 200 || ($resource['resourceType'] ?? '') !== 'Condition') {
                $fail('The Condition resource could not be read: ' . conditionErrorMessage($httpCode, $resource), $httpCode, conditionRawResponse($resource, $raw));
            }
            $resource['verificationStatus'] = [
                'coding' => [[
                    'system'  => 'http://terminology.hl7.org/CodeSystem/condition-ver-status',
                    'code'    => 'entered-in-error',
                    'display' => 'Entered in Error',
                ]],
            ];
            [$httpCode, $body, $raw] = conditionSatusehatRequest($context, 'PUT', $path, $resource);
            if (($httpCode !== 200 && $httpCode !== 201) || ($body['verificationStatus']['coding'][0]['code'] ?? '') !== 'entered-in-error') {
                $fail('The Condition status could not be updated: ' . conditionErrorMessage($httpCode, $body), $httpCode, conditionRawResponse($body, $raw));
            }
        } catch (UnexpectedValueException $exception) {
            $fail($exception->getMessage());
        }
    }

    // ---------- Hapus data lokal ----------
    $Conn->prepare('DELETE FROM diagnosis WHERE diagnosisId = :id')->execute([':id' => $diagnosisId]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Condition');
    conditionJson([
        'status'  => 'success',
        'message' => $conditionId !== ''
            ? 'Diagnosis deleted permanently. The SATUSEHAT Condition verification status is now entered-in-error.'
            : 'Diagnosis deleted permanently.',
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Condition Resume delete] ' . $exception->getMessage());
    conditionJson(['status' => 'error', 'message' => 'The diagnosis could not be deleted.'], 500);
}
