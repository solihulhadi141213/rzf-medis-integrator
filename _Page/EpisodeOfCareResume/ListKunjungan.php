<?php
/**
 * ListKunjungan.php
 * Mengembalikan daftar kunjungan milik pasien untuk pilihan "Kunjungan Awal" pada form tambah.
 * Kunjungan yang sudah terikat episode of care ditampilkan nonaktif (K17). Tanggal lokal ikut dikirim
 * sebagai nilai bawaan Tanggal Mulai.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!eocResumeHasAccess('Create Episode Of Care')) {
    eocResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$patientId = eocResumePostId('patientId');
if ($patientId < 1) {
    eocResumeJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $options = [];
    foreach (eocResumePatientEncounters($patientId) as $encounter) {
        $linked = !empty($encounter['episodeOfCareId']);
        $options[] = [
            'id'       => (int) $encounter['encounterId'],
            'text'     => eocResumeEncounterLabel($encounter['registrationDatetime'], $encounter['destination']) . ($linked ? ' - sudah terikat episode of care' : ''),
            'date'     => eocResumeLocalDay($encounter['registrationDatetime']),
            'disabled' => $linked,
        ];
    }
    eocResumeJson(['status' => 'success', 'encounters' => $options]);
} catch (Throwable $exception) {
    error_log('[EOC Resume encounters] ' . $exception->getMessage());
    eocResumeJson(['status' => 'error', 'message' => 'The visit list could not be loaded.'], 500);
}
