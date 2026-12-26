<?php
/**
 * FormTambahObservationResume.php
 * Menampilkan form tambah hasil pemeriksaan (dimuat setiap modal dibuka agar waktu default selalu terkini).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!observationHasAccess('Tambah Observation Resume')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}
observationResumeRenderFormFields('add');
exit;
