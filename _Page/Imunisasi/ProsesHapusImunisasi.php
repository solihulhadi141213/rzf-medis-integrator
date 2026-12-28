<?php
/**
 * ProsesHapusImunisasi.php
 * Menghapus permanen data imunisasi. Bila sudah terkirim ke SATUSEHAT, status resource Immunization
 * lebih dulu diubah menjadi entered-in-error; bila gagal, penghapusan dibatalkan (K10).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiHasAccess('Hapus Imunisasi')) {
    imunisasiJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
imunisasiRequireCsrf();

// ---------- Ambil Input ----------
$recordId = imunisasiPostId('id_imunisasi');
if ($recordId < 1) {
    imunisasiJson(['status' => 'error', 'message' => 'The immunization ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT id_immunization FROM imunisasi WHERE id_imunisasi = :id FOR UPDATE');
    $lock->execute([':id' => $recordId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        imunisasiJson(['status' => 'error', 'message' => 'The immunization was not found.'], 404);
    }

    // ---------- Ubah status resource SATUSEHAT menjadi entered-in-error (bila sudah terkirim) ----------
    $immunizationId = trim((string) ($existing['id_immunization'] ?? ''));
    if ($immunizationId !== '') {
        $fail = static function (string $message, ?int $httpCode = null, string $response = '') use ($Conn): void {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            imunisasiJson([
                'status'    => 'error',
                'message'   => 'The deletion was cancelled. ' . $message,
                'http_code' => $httpCode,
                'response'  => $response,
            ], 502);
        };
        try {
            $context = imunisasiSatusehatContext();
            $path = '/' . rawurlencode($immunizationId);
            [$httpCode, $resource, $raw] = imunisasiSatusehatRequest($context, 'GET', $path);
            if ($httpCode !== 200 || ($resource['resourceType'] ?? '') !== 'Immunization') {
                $fail('The Immunization resource could not be read: ' . imunisasiErrorMessage($httpCode, $resource), $httpCode, imunisasiRawResponse($resource, $raw));
            }
            $resource['status'] = 'entered-in-error';
            [$httpCode, $body, $raw] = imunisasiSatusehatRequest($context, 'PUT', $path, $resource);
            if (($httpCode !== 200 && $httpCode !== 201) || ($body['status'] ?? '') !== 'entered-in-error') {
                $fail('The Immunization status could not be updated: ' . imunisasiErrorMessage($httpCode, $body), $httpCode, imunisasiRawResponse($body, $raw));
            }
        } catch (UnexpectedValueException $exception) {
            $fail($exception->getMessage());
        }
    }

    // ---------- Hapus data lokal ----------
    $Conn->prepare('DELETE FROM imunisasi WHERE id_imunisasi = :id')->execute([':id' => $recordId]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Hapus Imunisasi');
    imunisasiJson([
        'status'  => 'success',
        'message' => $immunizationId !== ''
            ? 'Immunization deleted permanently. The SATUSEHAT Immunization status is now entered-in-error.'
            : 'Immunization deleted permanently.',
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Imunisasi delete] ' . $exception->getMessage());
    imunisasiJson(['status' => 'error', 'message' => 'The immunization could not be deleted.'], 500);
}
