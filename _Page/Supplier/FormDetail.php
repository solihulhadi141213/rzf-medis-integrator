<?php
/**
 * FormDetail.php
 * Menampilkan detail lengkap data master supplier berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!supplierHasAccess('List Supplier')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id = filter_var($_POST['id_supplier'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? supplierGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data supplier tidak ditemukan.</div>';
    exit;
}

// ---------- Zona Waktu Pengguna ----------
$userTimezoneName = $_SESSION['SessionUserTimezone'] ?? 'UTC';
try {
    $userTimezone = new DateTimeZone($userTimezoneName);
} catch (Throwable) {
    $userTimezone = new DateTimeZone('UTC');
}

// ---------- Label Field ----------
$labels = supplierFieldLabels();
?>
<!-- Data Supplier -->
<?php foreach ($labels as $field => $label): ?>
    <div class="row mb-2">
        <div class="col-sm-3 text-muted"><?= supplierEscape($label) ?></div>
        <div class="col-sm-9"><?= nl2br(supplierEscape($data[$field] ?? '-')) ?></div>
    </div>
<?php endforeach; ?>

<!-- Metadata -->
<hr>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">ID Supplier</div>
    <div class="col-sm-9">#<?= (int)$data['id_supplier'] ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Dibuat</div>
    <div class="col-sm-9">
        <?= supplierEscape(supplierFormatDateTime($data['create_at'] ?? '', $userTimezone)) ?>
        <?php if (!empty($data['created_by_name'])): ?>
            <span class="text-muted">oleh <?= supplierEscape($data['created_by_name']) ?></span>
        <?php endif; ?>
    </div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Diperbarui</div>
    <div class="col-sm-9">
        <?= supplierEscape(supplierFormatDateTime($data['update_at'] ?? '', $userTimezone)) ?>
        <?php if (!empty($data['updated_by_name'])): ?>
            <span class="text-muted">oleh <?= supplierEscape($data['updated_by_name']) ?></span>
        <?php endif; ?>
    </div>
</div>
