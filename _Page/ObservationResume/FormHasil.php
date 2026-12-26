<?php
/**
 * FormHasil.php
 * Fragmen input hasil pemeriksaan sesuai tipe hasil referensi yang dipilih.
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!observationHasAccess('Tambah Observation Resume') && !observationHasAccess('Edit Observation Resume')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

// ---------- Ambil Input ----------
$prefix = observationInput('prefix') === 'edit' ? 'edit' : 'add';
$referenceId = observationPostId('observationReferenceId');

// ---------- Proses Database ----------
try {
    $reference = $referenceId > 0 ? observationResumeGetReference($referenceId) : null;
    observationResumeRenderResultField($reference, $prefix);
} catch (Throwable $exception) {
    error_log('[Observation Resume result field] ' . $exception->getMessage());
    echo '<div class="alert alert-danger mb-0">Form hasil pemeriksaan gagal dimuat.</div>';
}
exit;
