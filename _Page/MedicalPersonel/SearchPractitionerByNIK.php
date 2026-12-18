<?php
/**
 * SearchPractitionerByNIK.php
 * Mencari ID Practitioner SATUSEHAT berdasarkan NIK.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('Search Medical Personel By NIK')) {
    medicalPersonelJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    medicalPersonelJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
medicalPersonelRequireCsrf();

try {
    $nik = medicalPersonelInput('nik');
} catch (InvalidArgumentException $exception) {
    medicalPersonelJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}
if (!preg_match('/^[0-9]{16}$/', $nik)) {
    medicalPersonelJson(['status' => 'error', 'message' => 'NIK must contain exactly 16 digits.'], 422);
}

try {
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[MedicalPersonel practitioner search] SATUSEHAT token generation failed.');
        medicalPersonelJson(['status' => 'error', 'message' => 'SATUSEHAT is unavailable. Check its active credentials.'], 502);
    }

    $baseUrl = rtrim((string)($tokenResult['baseUrl'] ?? ''), '/');
    $token = (string)($tokenResult['token'] ?? '');
    if ($baseUrl === '' || $token === '') {
        medicalPersonelJson(['status' => 'error', 'message' => 'SATUSEHAT is unavailable. Check its active credentials.'], 502);
    }

    $identifier = rawurlencode('https://fhir.kemkes.go.id/id/nik|' . $nik);
    $url = $baseUrl . '/fhir-r4/v1/Practitioner?identifier=' . $identifier;
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token,
            'Accept: application/fhir+json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($curl);
    $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        error_log('[MedicalPersonel practitioner search] SATUSEHAT request failed: ' . ($curlError !== '' ? $curlError : 'HTTP ' . $httpCode));
        medicalPersonelJson(['status' => 'error', 'message' => 'Unable to search SATUSEHAT right now.'], 502);
    }

    $bundle = json_decode($response, true);
    if (!is_array($bundle) || ($bundle['resourceType'] ?? '') !== 'Bundle') {
        error_log('[MedicalPersonel practitioner search] SATUSEHAT returned an invalid FHIR response.');
        medicalPersonelJson(['status' => 'error', 'message' => 'SATUSEHAT returned an invalid response.'], 502);
    }

    $entries = $bundle['entry'] ?? [];
    $resource = is_array($entries) && isset($entries[0]) && is_array($entries[0])
        ? ($entries[0]['resource'] ?? [])
        : [];
    $practitionerId = is_array($resource) ? ($resource['id'] ?? '') : '';
    if (!is_string($practitionerId) || $practitionerId === '' || mb_strlen($practitionerId, 'UTF-8') > 50) {
        medicalPersonelJson(['status' => 'error', 'message' => 'No Practitioner was found for this NIK.'], 404);
    }

    medicalPersonelJson([
        'status' => 'success',
        'message' => 'Practitioner found.',
        'id_practitioner' => $practitionerId,
    ]);
} catch (Throwable $exception) {
    error_log('[MedicalPersonel practitioner search] ' . $exception->getMessage());
    medicalPersonelJson(['status' => 'error', 'message' => 'Unable to search SATUSEHAT right now.'], 502);
}
