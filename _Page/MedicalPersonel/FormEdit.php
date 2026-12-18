<?php
/**
 * FormEdit.php
 * Menampilkan formulir edit tenaga medis.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('Update Medical Personel')) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Access denied.</div>');
}

$id = filter_var($_POST['medicalPersonelId'] ?? '', FILTER_VALIDATE_INT);
try {
    $data = $id && $id > 0 ? medicalPersonelGetRecord((int)$id) : null;
} catch (Throwable $exception) {
    error_log('[MedicalPersonel edit form] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger">Unable to load the medical personel record.</div>');
}
if (!$data || (int)$data['status'] !== 1) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Medical personel was not found.</div>');
}
$csrfToken = medicalPersonelCsrfToken();
$canSearchPractitioner = medicalPersonelHasAccess('Search Medical Personel By NIK');
$canUpdatePhoto = medicalPersonelHasAccess('Update Medical Personel Photo');
?>
<input type="hidden" name="csrf_token" value="<?= medicalPersonelEscape($csrfToken) ?>">
<input type="hidden" name="medicalPersonelId" value="<?= (int)$data['medicalPersonelId'] ?>">
<div class="medical-personel-region-fields"
     data-province-id="<?= (int)($data['provinceId'] ?? 0) ?>"
     data-city-id="<?= (int)($data['cityId'] ?? 0) ?>"
     data-district-id="<?= (int)($data['districtId'] ?? 0) ?>"
     data-village-id="<?= (int)($data['villageId'] ?? 0) ?>">
    <div class="mb-3">
        <label for="medicalPersonelCode_edit" class="form-label">Kode Tenaga Medis <span class="text-danger">*</span></label>
        <input type="text" name="medicalPersonelCode" id="medicalPersonelCode_edit" class="form-control" maxlength="20" required value="<?= medicalPersonelEscape($data['medicalPersonelCode']) ?>">
    </div>
    <div class="mb-3">
        <label for="medicalPersonelCategory_edit" class="form-label">Kategori Praktisi <span class="text-danger">*</span></label>
        <select name="medicalPersonelCategory" id="medicalPersonelCategory_edit" class="form-select" required>
            <option value="">Pilih kategori</option>
            <?php foreach (medicalPersonelCategories() as $category): ?>
                <option value="<?= medicalPersonelEscape($category) ?>"<?= $data['medicalPersonelCategory'] === $category ? ' selected' : '' ?>><?= medicalPersonelEscape($category) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label for="name_edit" class="form-label">Nama Praktisi <span class="text-danger">*</span></label>
        <input type="text" name="name" id="name_edit" class="form-control" maxlength="255" required value="<?= medicalPersonelEscape($data['name']) ?>">
    </div>
    <div class="mb-3">
        <label for="nik_edit" class="form-label">NIK</label>
        <input type="text" name="nik" id="nik_edit" class="form-control" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" value="<?= medicalPersonelEscape($data['nik']) ?>">
        <small class="form-text text-muted">Isi 16 digit untuk mencari ID Practitioner di SATUSEHAT.</small>
    </div>
    <div class="mb-3">
        <label for="id_practitioner_edit" class="form-label">ID Practitioner</label>
        <div class="input-group">
            <input type="text" name="id_practitioner" id="id_practitioner_edit" class="form-control" maxlength="50" value="<?= medicalPersonelEscape($data['id_practitioner']) ?>">
            <?php if ($canSearchPractitioner): ?>
                <button type="button" class="btn btn-outline-primary medical-personel-search-practitioner" data-form="ProsesEdit">
                    <i class="bi bi-search" aria-hidden="true"></i> Cari dari SATUSEHAT
                </button>
            <?php endif; ?>
        </div>
        <div class="form-text" id="search_practitioner_result_edit"></div>
    </div>
    <div class="mb-3">
        <label for="gender_edit" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
        <select name="gender" id="gender_edit" class="form-select" required>
            <option value="">Pilih jenis kelamin</option>
            <option value="Male"<?= $data['gender'] === 'Male' ? ' selected' : '' ?>>Laki-laki</option>
            <option value="Female"<?= $data['gender'] === 'Female' ? ' selected' : '' ?>>Perempuan</option>
        </select>
    </div>
    <div class="mb-3">
        <label for="email_edit" class="form-label">Alamat Email</label>
        <input type="email" name="email" id="email_edit" class="form-control" maxlength="255" value="<?= medicalPersonelEscape($data['email']) ?>">
    </div>
    <div class="mb-3">
        <label for="phone_edit" class="form-label">No. Kontak</label>
        <input type="text" name="phone" id="phone_edit" class="form-control" maxlength="20" inputmode="numeric" pattern="[0-9]*" value="<?= medicalPersonelEscape($data['phone']) ?>">
    </div>
    <fieldset class="mb-3">
        <legend class="form-label fs-6">Status Warga Negara <span class="text-danger">*</span></legend>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="citizenshipStatus" id="citizenship_wni_edit" value="WNI"<?= $data['citizenshipStatus'] === 'WNI' ? ' checked' : '' ?> required>
            <label class="form-check-label" for="citizenship_wni_edit">WNI</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="citizenshipStatus" id="citizenship_wna_edit" value="WNA"<?= $data['citizenshipStatus'] === 'WNA' ? ' checked' : '' ?> required>
            <label class="form-check-label" for="citizenship_wna_edit">WNA</label>
        </div>
    </fieldset>
    <h6 class="fw-bold mt-4">Alamat / Domisili</h6>
    <div class="mb-3">
        <label for="provinceId_edit" class="form-label">Provinsi</label>
        <select name="provinceId" id="provinceId_edit" class="form-select"><option value="">Pilih provinsi</option></select>
    </div>
    <div class="mb-3">
        <label for="cityId_edit" class="form-label">Kabupaten/Kota</label>
        <select name="cityId" id="cityId_edit" class="form-select" disabled><option value="">Pilih kabupaten/kota</option></select>
    </div>
    <div class="mb-3">
        <label for="districtId_edit" class="form-label">Kecamatan</label>
        <select name="districtId" id="districtId_edit" class="form-select" disabled><option value="">Pilih kecamatan</option></select>
    </div>
    <div class="mb-3">
        <label for="villageId_edit" class="form-label">Desa/Kelurahan</label>
        <select name="villageId" id="villageId_edit" class="form-select" disabled><option value="">Pilih desa/kelurahan</option></select>
    </div>
    <div class="mb-3">
        <label for="postalCode_edit" class="form-label">Kode Pos</label>
        <input type="text" name="postalCode" id="postalCode_edit" class="form-control" maxlength="5" inputmode="numeric" pattern="[0-9]*" value="<?= medicalPersonelEscape($data['postalCode']) ?>">
    </div>
    <div class="mb-3">
        <label for="address_edit" class="form-label">Alamat Selengkapnya</label>
        <textarea name="address" id="address_edit" class="form-control" rows="3" maxlength="65535"><?= medicalPersonelEscape($data['address']) ?></textarea>
    </div>
    <div class="mb-3">
        <?php if (!empty($data['photo'])): ?>
            <div class="mb-2"><img src="_Page/MedicalPersonel/Foto.php?id=<?= (int)$data['medicalPersonelId'] ?>" alt="Foto praktisi" class="img-thumbnail" style="max-width: 120px; max-height: 120px;"></div>
        <?php endif; ?>
        <?php if ($canUpdatePhoto): ?>
            <label for="photo_edit" class="form-label">Foto Praktisi</label>
            <input type="file" name="photo" id="photo_edit" class="d-none" accept=".jpg,.jpeg,.png,.gif,.svg,.webp">
            <div class="dropzone-medical-personel" id="medicalPersonelPhotoDropzone_edit" role="button" tabindex="0">
                <i class="bi bi-cloud-upload" aria-hidden="true"></i>
                <div id="medicalPersonelPhotoText_edit">Pilih foto pengganti (maksimal 5 MB)</div>
            </div>
            <small class="form-text text-muted">Format JPG, PNG, GIF, SVG, atau WEBP; maksimal 5 MB. Foto lama akan diganti saat foto baru disimpan.</small>
        <?php else: ?>
            <div class="small text-muted">Foto Praktisi: tidak memiliki izin untuk mengubah foto.</div>
        <?php endif; ?>
    </div>
    <div class="small text-muted mb-3">Status pendaftaran: <?= (int)$data['status'] === 1 ? 'Aktif' : 'Tidak aktif' ?></div>
</div>
