<?php
/**
 * FormHapus.php
 * Menampilkan konfirmasi penghapusan tenaga medis.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('Delete Medical Personel')) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Access denied.</div>');
}

$id = filter_var($_POST['medicalPersonelId'] ?? '', FILTER_VALIDATE_INT);
try {
    $data = $id && $id > 0 ? medicalPersonelGetRecord((int)$id) : null;
} catch (Throwable $exception) {
    error_log('[MedicalPersonel delete form] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger">Unable to load the medical personel record.</div>');
}
if (!$data || (int)$data['status'] !== 1) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Medical personel was not found.</div>');
}
?>
<input type="hidden" name="csrf_token" value="<?= medicalPersonelEscape(medicalPersonelCsrfToken()) ?>">
<input type="hidden" name="medicalPersonelId" value="<?= (int)$data['medicalPersonelId'] ?>">
<div class="row g-3 mb-3">
    <div class="col-sm-4"><strong>Kode</strong><div><?= medicalPersonelEscape($data['medicalPersonelCode']) ?></div></div>
    <div class="col-sm-4"><strong>Kategori</strong><div><?= medicalPersonelEscape($data['medicalPersonelCategory']) ?></div></div>
    <div class="col-sm-4"><strong>Nama Praktisi</strong><div><?= medicalPersonelEscape($data['name']) ?></div></div>
    <div class="col-sm-4"><strong>NIK</strong><div><?= medicalPersonelEscape($data['nik'] ?: '-') ?></div></div>
    <div class="col-sm-4"><strong>ID Practitioner</strong><div><?= medicalPersonelEscape($data['id_practitioner'] ?: '-') ?></div></div>
    <div class="col-sm-4"><strong>No. Kontak</strong><div><?= medicalPersonelEscape($data['phone'] ?: '-') ?></div></div>
</div>
<div class="alert alert-danger">Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
