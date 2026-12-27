<?php
/**
 * FormTambahProcedureResume.php
 * Menampilkan form tambah tindakan (dimuat setiap modal dibuka agar selalu kosong).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Create Procedure')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}
procedureResumeRenderFormFields('add');
exit;
