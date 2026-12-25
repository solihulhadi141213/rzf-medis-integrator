<?php
/**
 * ListKunjungan.php
 * Mengembalikan daftar kunjungan milik pasien untuk pilihan "Tanggal Kunjungan" pada form alergi.
 * Label: tanggal kunjungan (zona waktu pengguna) dan tujuan kunjungan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergyHasAccess('Create Allergy') && !allergyHasAccess('Update Allergy')) {
    allergyJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$patientId = allergyPostId('patientId');
if ($patientId < 1) {
    allergyJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (allergyPatientEncounters($patientId) as $encounter) {
        $options[] = [
            'id'   => (int) $encounter['encounterId'],
            'text' => allergyEncounterLabel($encounter['registrationDatetime'], $encounter['destination']),
        ];
    }
    allergyJson(['status' => 'success', 'encounters' => $options]);
} catch (Throwable $exception) {
    error_log('[Allergy encounters] ' . $exception->getMessage());
    allergyJson(['status' => 'error', 'message' => 'The visit list could not be loaded.'], 500);
}
