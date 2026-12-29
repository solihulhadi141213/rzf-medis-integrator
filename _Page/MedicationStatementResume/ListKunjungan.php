<?php
/**
 * ListKunjungan.php
 * Mengembalikan daftar kunjungan milik pasien (terbaru di atas) untuk pilihan "Kunjungan" pada form tambah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationStatementResumeHasAccess('Tambah Medication Statement')) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$patientId = medicationStatementResumePostId('patientId');
if ($patientId < 1) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (medicationStatementResumePatientEncounters($patientId) as $encounter) {
        $options[] = [
            'id'   => (int) $encounter['encounterId'],
            'text' => $encounter['EncounterCode'] . ' - ' . medicationStatementResumeEncounterLabel($encounter['registrationDatetime'], $encounter['destination']),
        ];
    }
    medicationStatementResumeJson(['status' => 'success', 'encounters' => $options]);
} catch (Throwable $exception) {
    error_log('[Medication Statement Resume encounters] ' . $exception->getMessage());
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The visit list could not be loaded.'], 500);
}
