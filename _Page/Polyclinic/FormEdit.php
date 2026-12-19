<?php
/**
 * FormEdit.php
 * Menampilkan form edit Poliklinik (tampilan vertikal).
 * ID Location yang sudah terisi hanya dapat diperbarui ke SATUSEHAT (readonly),
 * sedangkan yang masih kosong dapat digenerate dari SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

if (!polyclinicHasAccess('Update Polyclinic')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['id_polyclinic'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? polyclinicGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data poliklinik tidak ditemukan.</div>';
    exit;
}

$hasLocation = trim((string)$data['satuSehatCode']) !== '';
$isActive    = (int)$data['polyclinicStatus'] === 1;
?>

<input type="hidden" name="id_polyclinic" value="<?= (int)$data['polyclinicId'] ?>">

<div class="mb-3">
    <label class="form-label" for="kode_poli_edit">Kode Poliklinik <span class="text-danger">*</span></label>
    <div class="input-group">
        <input name="kode_poli" id="kode_poli_edit" class="form-control" maxlength="255" required value="<?= polyclinicEscape($data['polyclinicCode']) ?>">
        <button type="button" class="btn btn-outline-secondary" id="btnGenerateKodeEdit" title="Generate kode otomatis"><i class="bi bi-magic"></i> Generate</button>
    </div>
</div>

<div class="mb-3">
    <label class="form-label" for="nama_poli_edit">Nama Poliklinik <span class="text-danger">*</span></label>
    <input name="nama_poli" id="nama_poli_edit" class="form-control" maxlength="255" required value="<?= polyclinicEscape($data['polyclinicName']) ?>">
</div>

<div class="mb-3">
    <label class="form-label" for="id_location_edit">ID Location (SATUSEHAT)</label>
    <input name="id_location" id="id_location_edit" class="form-control" maxlength="255"
        value="<?= polyclinicEscape($data['satuSehatCode']) ?>" readonly>
    <?php if ($hasLocation): ?>
        <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" name="update_satusehat" value="1" id="chk_update_satusehat">
            <label class="form-check-label" for="chk_update_satusehat">Perbarui data ke Location SATUSEHAT</label>
        </div>
    <?php else: ?>
        <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" name="generate_satusehat" value="1" id="chk_generate_edit">
            <label class="form-check-label" for="chk_generate_edit">Generate ID Location dari SATUSEHAT</label>
        </div>
    <?php endif; ?>
</div>

<div class="mb-3">
    <label class="form-label d-block">Status</label>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="status_poli" id="status_active_edit" value="1" <?= $isActive ? 'checked' : '' ?>>
        <label class="form-check-label" for="status_active_edit">Active</label>
    </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="status_poli" id="status_inactive_edit" value="0" <?= !$isActive ? 'checked' : '' ?>>
        <label class="form-check-label" for="status_inactive_edit">Inactive</label>
    </div>
</div>
