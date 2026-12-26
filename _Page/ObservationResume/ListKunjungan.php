<?php
/**
 * ListKunjungan.php
 * Mengembalikan daftar kunjungan milik pasien untuk pilihan "Kunjungan" pada form tambah.
 * Label: tanggal kunjungan (zona waktu pengguna) dan tujuan kunjungan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Tambah Observation Resume')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$patientId = observationPostId('patientId');
if ($patientId < 1) {
    observationJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (observationResumePatientEncounters($patientId) as $encounter) {
        $options[] = [
            'id'   => (int) $encounter['encounterId'],
            'text' => observationResumeEncounterLabel($encounter['registrationDatetime'], $encounter['destination']),
        ];
    }
    observationJson(['status' => 'success', 'encounters' => $options]);
} catch (Throwable $exception) {
    error_log('[Observation Resume encounters] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The visit list could not be loaded.'], 500);
}
