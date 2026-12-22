<?php
/**
 * GenerateKode.php
 * Membuat kode kunjungan 20 digit: tanggal-jam lokal pengguna (YYYYMMDDHHmmss) + 6 digit acak, dijamin unik.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Create Encounter') && !encounterHasAccess('Update Encounter')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Proses ----------
try {
    patientJson(['status' => 'success', 'EncounterCode' => encounterGenerateCode()]);
} catch (Throwable $exception) {
    error_log('[Encounter code] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to generate a visit code.'], 500);
}
