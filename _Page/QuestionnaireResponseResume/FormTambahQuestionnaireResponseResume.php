<?php
/**
 * FormTambahQuestionnaireResponseResume.php
 * Menampilkan form tambah questionnaire response (dimuat setiap modal dibuka agar selalu kosong).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!questionnaireResponseResumeHasAccess('Tambah Questionnaire Response')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}
questionnaireResponseResumeRenderFormFields('add');
exit;
