<?php
/**
 * FormTambahMedicationStatementResume.php
 * Menampilkan form tambah medication statement (dimuat setiap modal dibuka agar selalu kosong).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!medicationStatementResumeHasAccess('Tambah Medication Statement')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}
medicationStatementResumeRenderFormFields('add');
exit;
