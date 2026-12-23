<?php
/**
 * ProsesGenerateKode.php
 * Membuat kode lokal unik MED-[12 digit] untuk obat atau DEV-[12 digit] untuk alkes.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('Create Medication (Non Racikan)') && !medicationHasAccess('Update Medication')) {
    medicationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationRequireCsrf();

// ---------- Validasi Input ----------
$group = medicationInput('medicationGroup');
if (!isset(medicationGroups()[$group])) {
    medicationJson(['status' => 'error', 'message' => 'Select the group before generating a code.'], 422);
}

// ---------- Proses ----------
try {
    medicationJson(['status' => 'success', 'code' => medicationGenerateCode($group)]);
} catch (Throwable $exception) {
    error_log('[Medication generate code] ' . $exception->getMessage());
    medicationJson(['status' => 'error', 'message' => 'The code could not be generated.'], 500);
}
