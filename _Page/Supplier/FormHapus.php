<?php
/**
 * FormHapus.php
 * Menampilkan detail data master supplier beserta konfirmasi hapus.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!supplierHasAccess('Delete Supplier')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id = filter_var($_POST['id_supplier'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? supplierGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data supplier tidak ditemukan.</div>';
    exit;
}

// ---------- Label Field ----------
$labels = supplierFieldLabels();
?>
<input type="hidden" name="id_supplier" value="<?= (int)$data['id_supplier'] ?>">

<!-- Detail Data yang Akan Dihapus -->
<?php foreach ($labels as $field => $label): ?>
    <div class="row mb-2">
        <div class="col-sm-3 text-muted"><?= supplierEscape($label) ?></div>
        <div class="col-sm-9"><?= nl2br(supplierEscape($data[$field] ?? '-')) ?></div>
    </div>
<?php endforeach; ?>

<!-- Konfirmasi Hapus -->
<div class="alert alert-warning mt-3 mb-0">
    Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini
</div>
