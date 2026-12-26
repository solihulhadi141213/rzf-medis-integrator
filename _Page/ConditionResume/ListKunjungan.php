<?php
/**
 * ListKunjungan.php
 * Mengembalikan daftar kunjungan milik pasien (semua status) untuk pilihan "Kunjungan" pada form tambah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('Create Condition')) {
    conditionJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$patientId = conditionPostId('patientId');
if ($patientId < 1) {
    conditionJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (conditionPatientEncounters($patientId) as $encounter) {
        $options[] = [
            'id'   => (int) $encounter['encounterId'],
            'text' => conditionEncounterLabel($encounter['registrationDatetime'], $encounter['destination']),
        ];
    }
    conditionJson(['status' => 'success', 'encounters' => $options]);
} catch (Throwable $exception) {
    error_log('[Condition Resume encounters] ' . $exception->getMessage());
    conditionJson(['status' => 'error', 'message' => 'The visit list could not be loaded.'], 500);
}
