<?php
/**
 * ListKunjungan.php
 * Mengembalikan daftar kunjungan milik pasien (semua status) untuk pilihan "Kunjungan" pada form tambah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Create Procedure')) {
    procedureResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$patientId = procedureResumePostId('patientId');
if ($patientId < 1) {
    procedureResumeJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (procedureResumePatientEncounters($patientId) as $encounter) {
        $options[] = [
            'id'   => (int) $encounter['encounterId'],
            'text' => procedureResumeEncounterLabel($encounter['registrationDatetime'], $encounter['destination']),
        ];
    }
    procedureResumeJson(['status' => 'success', 'encounters' => $options]);
} catch (Throwable $exception) {
    error_log('[Procedure Resume encounters] ' . $exception->getMessage());
    procedureResumeJson(['status' => 'error', 'message' => 'The visit list could not be loaded.'], 500);
}
