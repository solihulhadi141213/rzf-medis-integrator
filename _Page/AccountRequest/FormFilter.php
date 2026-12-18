<?php
/**
 * FormFilter.php
 * Mengembalikan kontrol input kata kunci pencarian dinamis untuk fitur Account Request.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!accountRequestHasAccess('List Account')) {
    echo '<input type="text" name="keyword" id="keyword_form" class="form-control" disabled>';
    exit;
}

// ---------- Ambil Input ----------
$keywordBy = accountRequestInput('keyword_by');

// ---------- Output HTML ----------
if ($keywordBy === 'status'):
?>
    <select name="keyword" id="keyword_form" class="form-select">
        <option value="">Semua Status</option>
        <option value="Pending">Pending</option>
        <option value="Diterima">Diterima</option>
        <option value="Ditolak">Ditolak</option>
    </select>
<?php else: ?>
    <input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari permintaan akses...">
<?php
endif;
exit;
