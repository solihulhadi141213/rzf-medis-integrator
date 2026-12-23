<?php
/**
 * ProsesCekDuplikat.php
 * Memeriksa duplikat Nama, Kode, atau Display Pemeriksaan saat pengguna mengetik.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Create Observation Reference') && !observationHasAccess('Update Observation Reference')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
$field = observationInput('field');
$value = observationInput('value');
$excludeId = observationPostId('observationReferenceId');
$labels = observationColumnLabels();
if (!in_array($field, ['observationName', 'observationCode', 'observationDisplay'], true) || mb_strlen($value, 'UTF-8') > 255) {
    observationJson(['status' => 'error', 'message' => 'The duplicate check request is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $duplicateStatus = observationFindDuplicate($field, $value, $excludeId);
    observationJson([
        'status'    => 'success',
        'duplicate' => $duplicateStatus !== null,
        'message'   => $duplicateStatus !== null ? observationDuplicateMessage($labels[$field], $value, $duplicateStatus) : '',
    ]);
} catch (Throwable $exception) {
    error_log('[Observation duplicate check] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The duplicate check could not be completed.'], 500);
}
