<?php
/**
 * ListKunjungan.php
 * Mengembalikan daftar kunjungan milik pasien (terbaru di atas) untuk pilihan "Kunjungan" pada form tambah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireResponseResumeHasAccess('Tambah Questionnaire Response')) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$patientId = questionnaireResponseResumePostId('patientId');
if ($patientId < 1) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (questionnaireResponseResumePatientEncounters($patientId) as $encounter) {
        $options[] = [
            'id'   => (int) $encounter['encounterId'],
            'text' => $encounter['EncounterCode'] . ' - ' . questionnaireResponseResumeEncounterLabel($encounter['registrationDatetime'], $encounter['destination']),
        ];
    }
    questionnaireResponseResumeJson(['status' => 'success', 'encounters' => $options]);
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume encounters] ' . $exception->getMessage());
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The visit list could not be loaded.'], 500);
}
