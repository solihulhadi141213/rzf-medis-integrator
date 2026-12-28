<?php
/**
 * ListKunjungan.php
 * Mengembalikan daftar kunjungan milik pasien (terbaru di atas) untuk pilihan "Kunjungan" pada form tambah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanResumeHasAccess('Create Care Plan')) {
    carePlanResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$patientId = carePlanResumePostId('patientId');
if ($patientId < 1) {
    carePlanResumeJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (carePlanResumePatientEncounters($patientId) as $encounter) {
        $options[] = [
            'id'   => (int) $encounter['encounterId'],
            'text' => $encounter['EncounterCode'] . ' - ' . carePlanResumeEncounterLabel($encounter['registrationDatetime'], $encounter['destination']),
        ];
    }
    carePlanResumeJson(['status' => 'success', 'encounters' => $options]);
} catch (Throwable $exception) {
    error_log('[Care Plan Resume encounters] ' . $exception->getMessage());
    carePlanResumeJson(['status' => 'error', 'message' => 'The visit list could not be loaded.'], 500);
}
