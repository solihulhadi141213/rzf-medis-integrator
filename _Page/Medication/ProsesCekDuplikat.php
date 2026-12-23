<?php
/**
 * ProsesCekDuplikat.php
 * Memeriksa duplikat Kode, Nama/Merek, Kode KFA, atau ID Medication saat pengguna mengetik.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('Create Medication (Non Racikan)') && !medicationHasAccess('Update Medication')) {
    medicationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
$field = medicationInput('field');
$value = medicationInput('value');
$excludeId = medicationPostId('medicationId');
$labels = [
    'medicationLocalCode' => 'Code',
    'medicationName'      => 'Name/Brand',
    'kfaCode'             => 'KFA code',
    'satuSehatCode'       => 'Medication ID',
];
if (!isset($labels[$field]) || mb_strlen($value, 'UTF-8') > 255) {
    medicationJson(['status' => 'error', 'message' => 'The duplicate check request is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $duplicate = medicationIsDuplicate($field, $value, $excludeId);
    medicationJson([
        'status'    => 'success',
        'duplicate' => $duplicate,
        'message'   => $duplicate ? $labels[$field] . ' "' . $value . '" is already registered.' : '',
    ]);
} catch (Throwable $exception) {
    error_log('[Medication duplicate check] ' . $exception->getMessage());
    medicationJson(['status' => 'error', 'message' => 'The duplicate check could not be completed.'], 500);
}
