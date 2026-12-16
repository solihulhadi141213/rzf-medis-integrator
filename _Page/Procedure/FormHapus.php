<?php
    require_once __DIR__ . '/Common.php';

    if (!procedureHasAccess('Delete Procedure Reference')) {
        echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }

    $id = filter_var($_POST['procedureReferenceId'] ?? '', FILTER_VALIDATE_INT);
    $data = $id ? procedureGetRecord((int)$id) : null;

    if (!$data) {
        echo '<div class="alert alert-danger">Data referensi tindakan tidak ditemukan.</div>';
        exit;
    }
?>
<input type="hidden" name="procedureReferenceId" value="<?= (int)$data['procedureReferenceId'] ?>">

<div class="row mb-2">
    <div class="col-sm-3 text-muted">Kategori Tindakan</div>
    <div class="col-sm-9"><?= nl2br(procedureEscape($data['procedureCategoryName'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Nama Tindakan</div>
    <div class="col-sm-9"><?= nl2br(procedureEscape($data['procedureName'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Body Site</div>
    <div class="col-sm-9"><?= nl2br(procedureEscape($data['bodySiteName'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">ICD9</div>
    <div class="col-sm-9"><?= nl2br(procedureEscape($data['icd9Description'] ?? '-')) ?></div>
</div>

<div class="alert alert-warning mb-0">
    Data Yang Sudah Dihapus Tidak Akan Bisa Dikembalikan.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>