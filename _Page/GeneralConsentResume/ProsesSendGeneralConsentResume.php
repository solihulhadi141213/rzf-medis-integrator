<?php
/**
 * ProsesSendGeneralConsentResume.php
 * Mengirim persetujuan pasien ke SATUSEHAT sebagai resource FHIR Consent (POST /fhir-r4/v1/Consent)
 * lalu menyimpan ID Consent yang dikembalikan ke general_consent.id_consent.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Update General Consent Resume')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
consentRequireCsrf();

// ---------- Ambil Input ----------
$id = consentPostId('id_general_consent');
if ($id < 1) {
    patientJson(['status' => 'error', 'message' => 'The General Consent ID is invalid.'], 422);
}

try {
    // ---------- Kunci baris agar dokumen tidak terkirim dua kali bersamaan ----------
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT id_general_consent FROM general_consent WHERE id_general_consent = :id FOR UPDATE');
    $lock->execute([':id' => $id]);
    if (!$lock->fetchColumn()) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'The General Consent document was not found.'], 404);
    }
    $data = consentGetRecord($id);

    // ---------- Periksa ulang kelengkapan di server ----------
    $missing = consentMissingMessages(consentSendChecklist($data));
    if ($missing) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'The document is not ready to be sent to SATUSEHAT.', 'missing' => $missing], 422);
    }

    // ---------- Kirim ke SATUSEHAT ----------
    $context = consentSatusehatContext();
    if ($context['organizationId'] === '') {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'The active SATUSEHAT credential has no Organization ID.'], 422);
    }
    [$httpCode, $body, $raw] = consentSatusehatRequest($context, 'POST', '', consentSatusehatResource($data, $context['organizationId']));
    if ($httpCode < 200 || $httpCode >= 300) {
        $Conn->rollBack();
        patientJson([
            'status'    => 'error',
            'message'   => consentSatusehatErrorMessage($body, $httpCode),
            'http_code' => $httpCode,
            'response'  => consentSatusehatRawResponse($body, $raw),
        ], 502);
    }
    $consentId = is_scalar($body['id'] ?? null) ? trim((string) $body['id']) : '';
    if ($consentId === '' || ($body['resourceType'] ?? '') !== 'Consent' || !preg_match('/^[A-Za-z0-9\-.]{1,64}$/', $consentId)) {
        $Conn->rollBack();
        error_log('[General Consent send] Response without a valid id: ' . substr(json_encode($body), 0, 500));
        patientJson([
            'status'    => 'error',
            'message'   => 'SATUSEHAT accepted the request but did not return a valid Consent ID.',
            'http_code' => $httpCode,
            'response'  => consentSatusehatRawResponse($body, $raw),
        ], 502);
    }

    // ---------- Simpan ID Consent ----------
    $Conn->prepare('UPDATE general_consent SET id_consent = :consentId WHERE id_general_consent = :id')
        ->execute([':consentId' => $consentId, ':id' => $id]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update General Consent Resume');
    patientJson(['status' => 'success', 'message' => 'Consent sent to SATUSEHAT. ID: ' . $consentId, 'id_consent' => $consentId]);
} catch (UnexpectedValueException $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 502);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[General Consent send] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'The Consent could not be sent.'], 500);
}
