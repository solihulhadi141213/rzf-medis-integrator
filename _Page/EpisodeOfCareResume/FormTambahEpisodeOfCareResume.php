<?php
/**
 * FormTambahEpisodeOfCareResume.php
 * Menampilkan form tambah episode of care (dimuat setiap modal dibuka agar selalu kosong).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!eocResumeHasAccess('Create Episode Of Care')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}
eocResumeRenderFormFields('add');
exit;
