<?php
/**
 * ListKunjungan.php
 * Mengembalikan daftar kunjungan milik pasien (terbaru di atas) untuk pilihan "Kunjungan" pada form tambah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionResumeHasAccess('Tambah Clinical Impression Resume')) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$patientId = clinicalImpressionResumePostId('patientId');
if ($patientId < 1) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (clinicalImpressionResumePatientEncounters($patientId) as $encounter) {
        $options[] = [
            'id'   => (int) $encounter['encounterId'],
            'text' => $encounter['EncounterCode'] . ' - ' . clinicalImpressionResumeEncounterLabel($encounter['registrationDatetime'], $encounter['destination']),
        ];
    }
    clinicalImpressionResumeJson(['status' => 'success', 'encounters' => $options]);
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume encounters] ' . $exception->getMessage());
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The visit list could not be loaded.'], 500);
}
