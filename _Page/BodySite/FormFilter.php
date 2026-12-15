<?php
/**
 * FormFilter.php
 * Mengembalikan elemen input filter berdasarkan field yang dipilih.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!bodySiteHasAccess('List Body Site')) {
    echo '<option value="">Akses ditolak</option>';
    exit;
}

$field = (string)($_POST['keyword_by'] ?? '');

// ---------- Pilihan Input Berdasarkan Field ----------
if (in_array($field, ['body_site_name', 'body_site_display', 'body_site_code', 'body_site_system'], true)) {
    ?>
    <input type="text" name="keyword" id="keyword_form" class="form-control">
    <?php
} else {
    ?>
    <input type="text" name="keyword" id="keyword_form" class="form-control">
    <?php
}
