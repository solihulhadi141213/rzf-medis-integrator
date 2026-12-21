<?php
/**
 * SearchPatientByNik.php
 * Mencari ID pasien (IHS / satuSehatCode) pada resource Patient SATUSEHAT berdasarkan NIK.
 * Untuk pasien bayi, pencarian memakai identifier NIK ibu (nik-ibu).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Search Patient By NIK')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    patientJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
patientRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
try {
    $nik = patientInput('nik');
    $isInfant = patientInput('isInfant') === '1';
} catch (InvalidArgumentException $exception) {
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}
if (!preg_match('/^[0-9]{16}$/', $nik)) {
    patientJson(['status' => 'error', 'message' => 'NIK must contain exactly 16 digits.'], 422);
}

// ---------- Permintaan ke SATUSEHAT ----------
try {
    $system = $isInfant ? 'https://fhir.kemkes.go.id/id/nik-ibu' : 'https://fhir.kemkes.go.id/id/nik';
    [$httpCode, $bundle] = patientSatusehatGet('Patient?identifier=' . rawurlencode($system . '|' . $nik));

    if ($httpCode < 200 || $httpCode >= 300 || !is_array($bundle) || ($bundle['resourceType'] ?? '') !== 'Bundle') {
        error_log('[Patient NIK search] SATUSEHAT responded with HTTP ' . $httpCode);
        patientJson(['status' => 'error', 'message' => 'SATUSEHAT returned an invalid response (HTTP ' . $httpCode . ').'], 502);
    }

    // Kumpulkan kandidat pasien dari Bundle
    $candidates = [];
    foreach (($bundle['entry'] ?? []) as $entry) {
        $resource = is_array($entry) ? ($entry['resource'] ?? null) : null;
        $patientId = is_array($resource) ? (string)($resource['id'] ?? '') : '';
        if ($patientId === '' || !preg_match('/^[A-Za-z0-9\-]{1,50}$/', $patientId)) {
            continue;
        }
        $name = $resource['name'][0]['text'] ?? '';
        $candidates[] = [
            'id'        => $patientId,
            'name'      => is_string($name) ? $name : '',
            'birthDate' => is_string($resource['birthDate'] ?? null) ? $resource['birthDate'] : '',
        ];
    }

    if (!$candidates) {
        patientJson(['status' => 'error', 'message' => 'No patient was found in SATUSEHAT for this NIK.'], 404);
    }
    patientJson([
        'status'        => 'success',
        'message'       => count($candidates) . ' patient(s) found in SATUSEHAT.',
        'satuSehatCode' => $candidates[0]['id'],
        'candidates'    => $candidates,
    ]);
} catch (UnexpectedValueException $exception) {
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 502);
} catch (Throwable $exception) {
    error_log('[Patient NIK search] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to search SATUSEHAT right now.'], 502);
}
