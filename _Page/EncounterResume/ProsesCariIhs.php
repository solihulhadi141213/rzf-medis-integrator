<?php
/**
 * ProsesCariIhs.php
 * Mencari ID IHS pasien pada resource Patient SATUSEHAT berdasarkan NIK pasien yang tersimpan
 * (identifier nik, atau nik-ibu untuk pasien bayi — sama seperti fitur Pasien). Memakai izin Update Patient.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Update Patient')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
encounterResumeRequireCsrf();

// ---------- Ambil NIK dari database (bukan dari input klien) ----------
$patientId = encounterResumePostId('patientId');
try {
    $stmt = $Conn->prepare('SELECT nik, isInfant FROM patient WHERE patientId = :id LIMIT 1');
    $stmt->execute([':id' => $patientId]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Encounter Resume IHS search] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'The patient could not be loaded.'], 500);
}
if (!$patient) {
    patientJson(['status' => 'error', 'message' => 'The patient was not found.'], 404);
}
$nik = (string) ($patient['nik'] ?? '');
if (!preg_match('/^[0-9]{16}$/', $nik)) {
    patientJson(['status' => 'error', 'message' => 'The patient NIK must contain exactly 16 digits.'], 422);
}

// ---------- Permintaan ke SATUSEHAT ----------
try {
    $system = (int) $patient['isInfant'] === 1 ? 'https://fhir.kemkes.go.id/id/nik-ibu' : 'https://fhir.kemkes.go.id/id/nik';
    [$httpCode, $bundle] = patientSatusehatGet('Patient?identifier=' . rawurlencode($system . '|' . $nik));
    if ($httpCode < 200 || $httpCode >= 300 || !is_array($bundle) || ($bundle['resourceType'] ?? '') !== 'Bundle') {
        error_log('[Encounter Resume IHS search] SATUSEHAT responded with HTTP ' . $httpCode);
        patientJson(['status' => 'error', 'message' => 'SATUSEHAT returned an invalid response (HTTP ' . $httpCode . ').'], 502);
    }

    $candidates = [];
    foreach (($bundle['entry'] ?? []) as $entry) {
        $resource = is_array($entry) ? ($entry['resource'] ?? null) : null;
        $id = is_array($resource) ? (string) ($resource['id'] ?? '') : '';
        if ($id === '' || !preg_match('/^[A-Za-z0-9\-]{1,50}$/', $id)) {
            continue;
        }
        $name = $resource['name'][0]['text'] ?? '';
        $candidates[] = [
            'id'        => $id,
            'name'      => is_string($name) ? $name : '',
            'gender'    => is_string($resource['gender'] ?? null) ? $resource['gender'] : '',
            'birthDate' => is_string($resource['birthDate'] ?? null) ? $resource['birthDate'] : '',
        ];
    }
    if (!$candidates) {
        patientJson(['status' => 'error', 'message' => 'No patient was found in SATUSEHAT for this NIK.'], 404);
    }
    patientJson([
        'status'     => 'success',
        'message'    => count($candidates) . ' patient(s) found in SATUSEHAT.',
        'candidates' => $candidates,
    ]);
} catch (UnexpectedValueException $exception) {
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 502);
} catch (Throwable $exception) {
    error_log('[Encounter Resume IHS search] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to search SATUSEHAT right now.'], 502);
}
