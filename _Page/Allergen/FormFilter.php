<?php
/**
 * FormFilter.php
 * Mengembalikan elemen input filter berdasarkan field yang dipilih.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!allergenHasAccess('List Allergen')) {
    echo '<option value="">Akses ditolak</option>';
    exit;
}

$field = (string)($_POST['keyword_by'] ?? '');

// ---------- Pilihan Input Berdasarkan Field ----------
if (in_array($field, ['allergenCategory', 'kategori_alergen'], true)) {
    ?>
    <select name="keyword" id="keyword_form" class="form-select">
        <option value="">Pilih kategori</option>
        <?php foreach (['Food', 'Medication', 'Environment', 'Biologic'] as $category): ?>
            <option value="<?= allergenEscape($category) ?>"><?= allergenEscape($category) ?></option>
        <?php endforeach; ?>
    </select>
    <?php
} else {
    ?>
    <input type="text" name="keyword" id="keyword_form" class="form-control">
    <?php
}
