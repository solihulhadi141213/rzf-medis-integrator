<?php
/**
 * FormFilter.php
 * Mengembalikan elemen input filter berdasarkan field yang dipilih.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!supplierHasAccess('List Supplier')) {
    echo '<option value="">Akses ditolak</option>';
    exit;
}

$field = (string)($_POST['keyword_by'] ?? '');

// ---------- Pilihan Input Berdasarkan Field ----------
if ($field === 'bank_name') {
    ?>
    <select name="keyword" id="keyword_form" class="form-select">
        <option value="">Pilih Bank</option>
        <?php foreach (['BCA', 'Mandiri', 'BNI', 'BRI', 'CIMB Niaga', 'Danamon', 'BTPN', 'Maybank', 'OCBC', 'Lainnya'] as $bank): ?>
            <option value="<?= supplierEscape($bank) ?>"><?= supplierEscape($bank) ?></option>
        <?php endforeach; ?>
    </select>
    <?php
} else {
    ?>
    <input type="text" name="keyword" id="keyword_form" class="form-control">
    <?php
}
