<?php
/**
 * FormHapus.php
 * Menampilkan konfirmasi hapus beserta detail data alergen yang akan dihapus.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!allergenHasAccess('Delete Allergen')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id = filter_var($_POST['id_alergi_alergen'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? allergenGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data alergen tidak ditemukan.</div>';
    exit;
}

// ---------- Pemetaan Label Kategori ----------
$categoryLabels = [
    'Food'      => 'Makanan',
    'Medication' => 'Obat',
    'Environment' => 'Lingkungan',
    'Biologic'  => 'Biologis',
];
?>

<input type="hidden" name="id_alergi_alergen" value="<?= (int)$data['AllergenId'] ?>">

<!-- Konfirmasi Hapus -->
<p>Data Yang Sudah Dihapus Tidak Akan Bisa Dikembalikan.<br> Apakah anda yakin akan menghapus data tersebut?</p>

<!-- Detail Data yang Akan Dihapus -->
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Kategori</div>
    <div class="col-sm-9"><?= allergenEscape($categoryLabels[$data['allergenCategory'] ?? ''] ?? $data['allergenCategory'] ?? '-') ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Nama alergen</div>
    <div class="col-sm-9"><?= nl2br(allergenEscape($data['allergenName'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Code</div>
    <div class="col-sm-9"><?= nl2br(allergenEscape($data['allergenCode'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Display</div>
    <div class="col-sm-9"><?= nl2br(allergenEscape($data['allergenDisplay'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">System</div>
    <div class="col-sm-9"><?= nl2br(allergenEscape($data['allergenSystem'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Dibuat</div>
    <div class="col-sm-9"><?= nl2br(allergenEscape($data['createAt'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Diperbarui</div>
    <div class="col-sm-9"><?= nl2br(allergenEscape($data['updateAt'] ?? '-')) ?></div>
</div>

<!-- Peringatan Riwayat Pasien -->
<div class="alert alert-warning mb-0">Data riwayat alergi pasien yang sudah tersimpan tidak ikut dihapus.</div>
