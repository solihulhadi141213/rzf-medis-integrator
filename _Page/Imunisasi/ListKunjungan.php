<?php
/**
 * ListKunjungan.php
 * Mengembalikan daftar kunjungan milik pasien (semua status) untuk pilihan "Kunjungan" pada form tambah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiHasAccess('Tambah Imunisasi')) {
    imunisasiJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$patientId = imunisasiPostId('patientId');
if ($patientId < 1) {
    imunisasiJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (imunisasiPatientEncounters($patientId) as $encounter) {
        $options[] = [
            'id'   => (int) $encounter['encounterId'],
            'text' => imunisasiEncounterLabel($encounter['registrationDatetime'], $encounter['destination']),
        ];
    }
    imunisasiJson(['status' => 'success', 'encounters' => $options]);
} catch (Throwable $exception) {
    error_log('[Imunisasi encounters] ' . $exception->getMessage());
    imunisasiJson(['status' => 'error', 'message' => 'The visit list could not be loaded.'], 500);
}
