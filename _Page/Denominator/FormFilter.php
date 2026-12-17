<?php
/**
 * FormFilter.php
 * Mengembalikan kontrol input kata kunci pencarian untuk fitur Denominator.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!denominatorHasAccess('List Medication Denominator')) {
    echo '<input type="text" name="keyword" id="keyword_form" class="form-control" disabled>';
    exit;
}
?>
<input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari data denominator...">
<?php exit; ?>
