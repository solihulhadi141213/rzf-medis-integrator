<?php
    require_once __DIR__ . '/Common.php';

    if (!procedureHasAccess('Update Procedure Reference')) {
        echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }

    $id = filter_var($_POST['procedureReferenceId'] ?? '', FILTER_VALIDATE_INT);
    $data = $id ? procedureGetRecord((int)$id) : null;

    if (!$data) {
        echo '<div class="alert alert-danger">Data referensi tindakan tidak ditemukan.</div>';
        exit;
    }

    $icd9SelectValue = (string)($data['icd9Code'] ?? '');
    if ($icd9SelectValue === '') {
        $icd9SelectValue = (string)($data['icd9Description'] ?? '');
    }
    $status = (int)($data['status'] ?? 0);
?>
<input type="hidden" name="procedureReferenceId" value="<?= (int)$data['procedureReferenceId'] ?>">

<fieldset class="border rounded-3 p-3 mb-3">
    <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">Kategori Tindakan</legend>
    <div class="row g-3">
        <div class="col-12">
            <div id="procedureCategorySelect2_edit">
                <label class="form-label" for="procedureCategoryName_edit">Kategori Tindakan <span class="text-danger">*</span></label>
                <select name="procedureCategoryName" id="procedureCategoryName_edit" class="form-select" required>
                    <option value="<?= procedureEscape($data['procedureCategoryName']) ?>" selected><?= procedureEscape($data['procedureCategoryName']) ?></option>
                </select>
            </div>
        </div>
        <div class="col-12">
            <label class="form-label" for="procedureCategoryCode_edit">Kode Kategori</label>
            <input name="procedureCategoryCode" id="procedureCategoryCode_edit" class="form-control" maxlength="50" value="<?= procedureEscape($data['procedureCategoryCode']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="procedureCategoryDipsplay_edit">Display Kategori</label>
            <input name="procedureCategoryDipsplay" id="procedureCategoryDipsplay_edit" class="form-control" maxlength="255" value="<?= procedureEscape($data['procedureCategoryDipsplay']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="procedureCategorySystem_edit">Sistem Referensi Kategori</label>
            <input name="procedureCategorySystem" id="procedureCategorySystem_edit" class="form-control" value="<?= procedureEscape($data['procedureCategorySystem']) ?>">
        </div>
    </div>
</fieldset>

<fieldset class="border rounded-3 p-3 mb-3">
    <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">Nama Tindakan</legend>
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label" for="procedureName_edit">Nama Tindakan <span class="text-danger">*</span></label>
            <input name="procedureName" id="procedureName_edit" class="form-control" maxlength="255" required value="<?= procedureEscape($data['procedureName']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="procedureCode_edit">Kode Tindakan</label>
            <input name="procedureCode" id="procedureCode_edit" class="form-control" maxlength="50" value="<?= procedureEscape($data['procedureCode']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="procedureDisplay_edit">Display Tindakan</label>
            <input name="procedureDisplay" id="procedureDisplay_edit" class="form-control" maxlength="255" value="<?= procedureEscape($data['procedureDisplay']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="procedureSystem_edit">Sistem Referensi Tindakan</label>
            <input name="procedureSystem" id="procedureSystem_edit" class="form-control" value="<?= procedureEscape($data['procedureSystem']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="status_edit">Status</label>
            <select name="status" id="status_edit" class="form-select">
                <option value="1" <?= $status === 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= $status === 0 ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
    </div>
</fieldset>

<fieldset class="border rounded-3 p-3 mb-3">
    <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">Lokasi Tubuh (Body Site)</legend>
    <div class="row g-3">
        <div class="col-12">
            <div id="bodySiteSelect2_edit">
                <label class="form-label" for="bodySiteName_edit">Nama Body Site <span class="text-danger">*</span></label>
                <select name="bodySiteName" id="bodySiteName_edit" class="form-select" required>
                    <option value="<?= procedureEscape($data['bodySiteName']) ?>" selected><?= procedureEscape($data['bodySiteName']) ?></option>
                </select>
            </div>
        </div>
        <div class="col-12">
            <label class="form-label" for="bodySiteCode_edit">Kode Body Site</label>
            <input name="bodySiteCode" id="bodySiteCode_edit" class="form-control" maxlength="50" value="<?= procedureEscape($data['bodySiteCode']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="bodySiteDisplay_edit">Display Body Site</label>
            <input name="bodySiteDisplay" id="bodySiteDisplay_edit" class="form-control" maxlength="255" value="<?= procedureEscape($data['bodySiteDisplay']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="bodySiteSystem_edit">Sistem Referensi Body Site</label>
            <input name="bodySiteSystem" id="bodySiteSystem_edit" class="form-control" value="<?= procedureEscape($data['bodySiteSystem']) ?>">
        </div>
    </div>
</fieldset>

<fieldset class="border rounded-3 p-3 mb-3">
    <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">ICD9</legend>
    <div class="row g-3">
        <div class="col-12">
            <div id="icd9Select2_edit">
                <label class="form-label" for="icd9Description_edit">Deskripsi ICD9</label>
                <select id="icd9Description_edit" class="form-select">
                    <option value="<?= procedureEscape($icd9SelectValue) ?>" selected><?= procedureEscape($data['icd9Description']) ?></option>
                </select>
                <input type="hidden" name="icd9Description" id="icd9DescriptionValue_edit" value="<?= procedureEscape($data['icd9Description']) ?>">
            </div>
        </div>
        <div class="col-12">
            <label class="form-label" for="icd9Code_edit">Kode ICD9</label>
            <input name="icd9Code" id="icd9Code_edit" class="form-control" maxlength="50" value="<?= procedureEscape($data['icd9Code']) ?>">
        </div>
    </div>
</fieldset>
