<?php
/**
 * FormTambahImunisasi.php
 * Menampilkan form tambah imunisasi (dimuat setiap modal dibuka agar selalu kosong).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!imunisasiHasAccess('Tambah Imunisasi')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}
imunisasiRenderFormFields('add');
exit;
