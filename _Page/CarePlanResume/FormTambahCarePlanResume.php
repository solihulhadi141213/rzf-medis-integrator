<?php
/**
 * FormTambahCarePlanResume.php
 * Menampilkan form tambah rencana perawatan (dimuat setiap modal dibuka agar selalu kosong).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!carePlanResumeHasAccess('Create Care Plan')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}
carePlanResumeRenderFormFields('add');
exit;
