<?php
/**
 * FormFilter.php
 * Mengembalikan kontrol input kata kunci pencarian untuk fitur Numerator.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!numeratorHasAccess('List Medication Numerator')) {
    echo '<input type="text" name="keyword" id="keyword_form" class="form-control" disabled>';
    exit;
}
?>
<input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari data numerator...">
<?php exit; ?>
