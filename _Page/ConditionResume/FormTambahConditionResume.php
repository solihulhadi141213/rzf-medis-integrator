<?php
/**
 * FormTambahConditionResume.php
 * Menampilkan form tambah diagnosis (dimuat setiap modal dibuka agar selalu kosong).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!conditionHasAccess('Create Condition')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}
conditionRenderFormFields('add');
exit;
