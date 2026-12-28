<?php
/**
 * ProsesHapusEpisodeOfCareResume.php
 * Menghapus permanen episode of care. Bila sudah terkirim ke SATUSEHAT, status resource EpisodeOfCare lebih dulu
 * diubah menjadi entered-in-error; bila gagal, penghapusan dibatalkan (K12).
 * Kunjungan yang terikat otomatis lepas melalui relasi encounter_to_eoc (ON DELETE SET NULL).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!eocResumeHasAccess('Delete Episode Of Care')) {
    eocResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
eocResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = eocResumePostId('episodeOfCareId');
if ($recordId < 1) {
    eocResumeJson(['status' => 'error', 'message' => 'The episode of care ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT satuSehatCode FROM episode_of_care WHERE episodeOfCareId = :id FOR UPDATE');
    $lock->execute([':id' => $recordId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        eocResumeJson(['status' => 'error', 'message' => 'The episode of care was not found.'], 404);
    }

    // ---------- Ubah status resource SATUSEHAT menjadi entered-in-error (bila sudah terkirim) ----------
    $episodeId = trim((string) ($existing['satuSehatCode'] ?? ''));
    if ($episodeId !== '') {
        $fail = static function (string $message, ?int $httpCode = null, string $response = '') use ($Conn): void {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            eocResumeJson([
                'status'    => 'error',
                'message'   => 'The deletion was cancelled. ' . $message,
                'http_code' => $httpCode,
                'response'  => $response,
            ], 502);
        };
        try {
            $context = eocResumeSatusehatContext();
            $path = '/' . rawurlencode($episodeId);
            [$httpCode, $resource, $raw] = eocResumeSatusehatRequest($context, 'GET', $path);
            if ($httpCode !== 200 || ($resource['resourceType'] ?? '') !== 'EpisodeOfCare') {
                $fail('The EpisodeOfCare resource could not be read: ' . eocResumeErrorMessage($httpCode, $resource), $httpCode, eocResumeRawResponse($resource, $raw));
            }
            $resource['status'] = 'entered-in-error';
            [$httpCode, $body, $raw] = eocResumeSatusehatRequest($context, 'PUT', $path, $resource);
            if (($httpCode !== 200 && $httpCode !== 201) || ($body['status'] ?? '') !== 'entered-in-error') {
                $fail('The EpisodeOfCare status could not be updated: ' . eocResumeErrorMessage($httpCode, $body), $httpCode, eocResumeRawResponse($body, $raw));
            }
        } catch (UnexpectedValueException $exception) {
            $fail($exception->getMessage());
        }
    }

    // ---------- Hapus data lokal (kunjungan terikat lepas otomatis) ----------
    $Conn->prepare('DELETE FROM episode_of_care WHERE episodeOfCareId = :id')->execute([':id' => $recordId]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Episode Of Care');
    eocResumeJson([
        'status'  => 'success',
        'message' => $episodeId !== ''
            ? 'Episode of care deleted permanently. The SATUSEHAT EpisodeOfCare status is now entered-in-error.'
            : 'Episode of care deleted permanently.',
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[EOC Resume delete] ' . $exception->getMessage());
    eocResumeJson(['status' => 'error', 'message' => 'The episode of care could not be deleted.'], 500);
}
