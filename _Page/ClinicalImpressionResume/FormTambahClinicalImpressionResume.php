<?php
/**
 * FormTambahClinicalImpressionResume.php
 * Menampilkan form tambah clinical impression (dimuat setiap modal dibuka agar selalu kosong).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!clinicalImpressionResumeHasAccess('Tambah Clinical Impression Resume')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}
clinicalImpressionResumeRenderFormFields('add');
exit;
