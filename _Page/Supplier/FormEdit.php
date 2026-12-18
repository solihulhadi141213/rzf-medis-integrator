<?php
/**
 * FormEdit.php
 * Menampilkan form edit master supplier berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!supplierHasAccess('Update Supplier')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id = filter_var($_POST['id_supplier'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? supplierGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data supplier tidak ditemukan.</div>';
    exit;
}

$currentBank = (string)($data['bank_name'] ?? '');
?>
<input type="hidden" name="id_supplier" value="<?= (int)$data['id_supplier'] ?>">

<!-- Segmen Informasi Perusahaan -->
<h6 class="fw-bold mb-3"><i class="bi bi-building me-1"></i> Informasi Perusahaan</h6>
<div class="mb-3">
    <label for="company_name_edit" class="form-label">Nama Perusahaan <span class="text-danger">*</span></label>
    <input type="text" name="company_name" id="company_name_edit" class="form-control" maxlength="255" required value="<?= supplierEscape($data['company_name']) ?>">
</div>
<div class="mb-3">
    <label for="company_contact_edit" class="form-label">No Kontak Perusahaan <span class="text-danger">*</span></label>
    <input type="text" name="company_contact" id="company_contact_edit" class="form-control" maxlength="20" required value="<?= supplierEscape($data['company_contact']) ?>">
    <small class="form-text text-muted">Gunakan angka, tanda hubung, spasi, atau tanda tambah.</small>
</div>
<div class="mb-3">
    <label for="company_email_edit" class="form-label">Email Perusahaan (Opsional)</label>
    <input type="email" name="company_email" id="company_email_edit" class="form-control" maxlength="255" value="<?= supplierEscape($data['company_email']) ?>">
</div>

<!-- Segmen Informasi PIC -->
<h6 class="fw-bold mb-3 mt-4"><i class="bi bi-person-badge me-1"></i> Informasi PIC</h6>
<div class="mb-3">
    <label for="company_address_edit" class="form-label">Alamat Operasional (Opsional)</label>
    <textarea name="company_address" id="company_address_edit" class="form-control" rows="2" maxlength="255"><?= supplierEscape($data['company_address']) ?></textarea>
</div>
<div class="mb-3">
    <label for="pic_name_edit" class="form-label">Nama Lengkap PIC <span class="text-danger">*</span></label>
    <input type="text" name="pic_name" id="pic_name_edit" class="form-control" maxlength="255" required value="<?= supplierEscape($data['pic_name']) ?>">
</div>
<div class="mb-3">
    <label for="pic_contact_edit" class="form-label">No Kontak PIC <span class="text-danger">*</span></label>
    <input type="text" name="pic_contact" id="pic_contact_edit" class="form-control" maxlength="20" required value="<?= supplierEscape($data['pic_contact']) ?>">
    <small class="form-text text-muted">Gunakan angka, tanda hubung, spasi, atau tanda tambah.</small>
</div>

<!-- Segmen Rekening Bank -->
<h6 class="fw-bold mb-3 mt-4"><i class="bi bi-bank me-1"></i> Rekening Bank</h6>
<div class="mb-3">
    <label for="bank_name_edit" class="form-label">Nama Bank (Opsional)</label>
    <select name="bank_name" id="bank_name_edit" class="form-select">
        <option value="">Pilih Bank</option>
        <?php if ($currentBank !== ''): ?>
            <option value="<?= supplierEscape($currentBank) ?>" selected><?= supplierEscape($currentBank) ?></option>
        <?php endif; ?>
    </select>
    <small class="form-text text-muted">Ketik untuk mencari atau menambahkan nama bank lain.</small>
</div>
<div class="mb-2">
    <label for="account_number_edit" class="form-label">No. Rekening (Opsional)</label>
    <input type="text" name="account_number" id="account_number_edit" class="form-control" maxlength="34" value="<?= supplierEscape($data['account_number']) ?>">
    <small class="form-text text-muted">Gunakan angka tanpa tanda baca selain spasi atau tanda hubung.</small>
</div>
