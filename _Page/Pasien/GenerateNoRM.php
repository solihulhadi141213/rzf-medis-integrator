<?php
/**
 * GenerateNoRM.php
 * Membuat usulan No.RM berikutnya (angka urut 8 digit setelah No.RM numerik tertinggi).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Create Patient') && !patientHasAccess('Update Patient')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Proses Database ----------
try {
    patientJson(['status' => 'success', 'noMedicalRecord' => patientNextMedicalRecord()]);
} catch (Throwable $exception) {
    error_log('[Patient generate RM] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to generate a medical record number.'], 500);
}
