<?php
/**
 * FormPasien.php
 * Template field form pasien yang dipakai bersama oleh form tambah (ModalPasien.php) dan form edit (FormEdit.php).
 *
 * Variabel yang harus disiapkan sebelum include:
 * - $formData            : array record pasien (kosong untuk tambah)
 * - $formSuffix          : akhiran id elemen ('' untuk tambah, '_edit' untuk edit)
 * - $formCanSearchNik    : bool izin pencarian IHS berdasarkan NIK
 */

$formData = $formData ?? [];
$formSuffix = $formSuffix ?? '';
$formCanSearchNik = $formCanSearchNik ?? false;
$fieldValue = static function (string $key, string $default = '') use ($formData): string {
    return (string)($formData[$key] ?? $default);
};
$isInfantValue = (int)($formData['isInfant'] ?? 0) === 1;
$photoText = !empty($formData['photo'])
    ? 'Pilih foto pengganti (maksimal 2 MB)'
    : 'Seret foto ke sini atau klik untuk memilih (maksimal 2 MB)';
?>
<!-- ---------- Master Rekam Medis ---------- -->
<h6 class="fw-bold mb-3"><i class="bi bi-folder2-open me-1" aria-hidden="true"></i> Master Rekam Medis</h6>
<div class="mb-3">
    <label for="isInfant<?= $formSuffix ?>" class="form-label">Kategori Pasien <span class="text-danger">*</span></label>
    <select name="isInfant" id="isInfant<?= $formSuffix ?>" class="form-select patient-is-infant" required>
        <option value="0"<?= !$isInfantValue ? ' selected' : '' ?>>Bukan Bayi</option>
        <option value="1"<?= $isInfantValue ? ' selected' : '' ?>>Bayi</option>
    </select>
</div>
<div class="mb-3">
    <label for="noMedicalRecord<?= $formSuffix ?>" class="form-label">No.RM <span class="text-danger">*</span></label>
    <div class="input-group">
        <input type="text" name="noMedicalRecord" id="noMedicalRecord<?= $formSuffix ?>" class="form-control" maxlength="20" required value="<?= patientEscape($fieldValue('noMedicalRecord')) ?>">
        <button type="button" class="btn btn-outline-primary patient-generate-rm" title="Buat No.RM berikutnya">
            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Generate
        </button>
    </div>
</div>
<div class="mb-3">
    <label for="motherMedicalRecord<?= $formSuffix ?>" class="form-label">No.RM Ibu</label>
    <select name="motherMedicalRecord" id="motherMedicalRecord<?= $formSuffix ?>" class="form-select patient-select2-mother"<?= $isInfantValue ? '' : ' disabled' ?>>
        <?php if ($fieldValue('motherMedicalRecord') !== ''): ?>
            <option value="<?= patientEscape($fieldValue('motherMedicalRecord')) ?>" data-nik="<?= patientEscape($formData['motherNik'] ?? '') ?>" selected>
                <?= patientEscape($fieldValue('motherMedicalRecord') . ($fieldValue('motherName') !== '' ? ' - ' . $fieldValue('motherName') : '')) ?>
            </option>
        <?php endif; ?>
    </select>
    <small class="form-text text-muted">Aktif bila kategori pasien adalah Bayi.</small>
</div>
<div class="mb-3">
    <label for="nik<?= $formSuffix ?>" class="form-label">NIK</label>
    <input type="text" name="nik" id="nik<?= $formSuffix ?>" class="form-control patient-numeric patient-nik" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" value="<?= patientEscape($fieldValue('nik')) ?>"<?= $isInfantValue ? ' readonly' : '' ?>>
    <small class="form-text text-muted">16 digit angka. Untuk pasien bayi, NIK otomatis memakai NIK ibu.</small>
</div>
<div class="mb-3">
    <label for="satuSehatCode<?= $formSuffix ?>" class="form-label">ID IHS</label>
    <div class="input-group">
        <input type="text" name="satuSehatCode" id="satuSehatCode<?= $formSuffix ?>" class="form-control" maxlength="50" value="<?= patientEscape($fieldValue('satuSehatCode')) ?>">
        <?php if ($formCanSearchNik): ?>
            <button type="button" class="btn btn-outline-primary patient-search-ihs" disabled>
                <i class="bi bi-search" aria-hidden="true"></i> Cari IHS
            </button>
        <?php endif; ?>
    </div>
    <div class="patient-ihs-result mt-2"></div>
</div>

<!-- ---------- Identitas Pasien ---------- -->
<h6 class="fw-bold mt-4 mb-3"><i class="bi bi-person-vcard me-1" aria-hidden="true"></i> Identitas Pasien</h6>
<div class="mb-3">
    <label for="name<?= $formSuffix ?>" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
    <input type="text" name="name" id="name<?= $formSuffix ?>" class="form-control" maxlength="255" required value="<?= patientEscape($fieldValue('name')) ?>">
</div>
<div class="mb-3">
    <label for="email<?= $formSuffix ?>" class="form-label">Email</label>
    <input type="email" name="email" id="email<?= $formSuffix ?>" class="form-control" maxlength="255" value="<?= patientEscape($fieldValue('email')) ?>">
</div>
<div class="mb-3">
    <label for="phone<?= $formSuffix ?>" class="form-label">No.Kontak</label>
    <input type="text" name="phone" id="phone<?= $formSuffix ?>" class="form-control patient-numeric" maxlength="15" inputmode="numeric" pattern="[0-9]*" value="<?= patientEscape($fieldValue('phone')) ?>">
</div>
<div class="mb-3">
    <label for="gender<?= $formSuffix ?>" class="form-label">Gender <span class="text-danger">*</span></label>
    <select name="gender" id="gender<?= $formSuffix ?>" class="form-select" required>
        <option value="">Pilih gender</option>
        <?php foreach (patientGenders() as $value => $label): ?>
            <option value="<?= patientEscape($value) ?>"<?= $fieldValue('gender') === $value ? ' selected' : '' ?>><?= patientEscape($label) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label for="birthPlace<?= $formSuffix ?>" class="form-label">Tempat Lahir</label>
    <input type="text" name="birthPlace" id="birthPlace<?= $formSuffix ?>" class="form-control" maxlength="255" value="<?= patientEscape($fieldValue('birthPlace')) ?>">
</div>
<div class="mb-3">
    <label for="birthDate<?= $formSuffix ?>" class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
    <input type="date" name="birthDate" id="birthDate<?= $formSuffix ?>" class="form-control" required max="<?= patientEscape(date('Y-m-d')) ?>" value="<?= patientEscape($fieldValue('birthDate')) ?>">
</div>
<div class="mb-3">
    <label for="religion<?= $formSuffix ?>" class="form-label">Agama</label>
    <select name="religion" id="religion<?= $formSuffix ?>" class="form-select">
        <option value="">Pilih agama</option>
        <?php foreach (patientReligions() as $religion): ?>
            <option value="<?= patientEscape($religion) ?>"<?= $fieldValue('religion') === $religion ? ' selected' : '' ?>><?= patientEscape($religion) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label for="martialStatus<?= $formSuffix ?>" class="form-label">Status Pernikahan</label>
    <select name="martialStatus" id="martialStatus<?= $formSuffix ?>" class="form-select">
        <option value="">Pilih status pernikahan</option>
        <?php foreach (patientMaritalStatuses() as $value => $label): ?>
            <option value="<?= patientEscape($value) ?>"<?= $fieldValue('martialStatus') === $value ? ' selected' : '' ?>><?= patientEscape($label) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label for="lastEducation<?= $formSuffix ?>" class="form-label">Pendidikan Terakhir</label>
    <select name="lastEducation" id="lastEducation<?= $formSuffix ?>" class="form-select">
        <option value="">Pilih pendidikan terakhir</option>
        <?php foreach (patientEducations() as $education): ?>
            <option value="<?= patientEscape($education) ?>"<?= $fieldValue('lastEducation') === $education ? ' selected' : '' ?>><?= patientEscape($education) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label for="occupation<?= $formSuffix ?>" class="form-label">Pekerjaan</label>
    <select name="occupation" id="occupation<?= $formSuffix ?>" class="form-select">
        <option value="">Pilih pekerjaan</option>
        <?php foreach (patientOccupations() as $occupation): ?>
            <option value="<?= patientEscape($occupation) ?>"<?= $fieldValue('occupation') === $occupation ? ' selected' : '' ?>><?= patientEscape($occupation) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label for="language<?= $formSuffix ?>" class="form-label">Bahasa</label>
    <select name="language" id="language<?= $formSuffix ?>" class="form-select patient-select2-distinct" data-field="language" data-maxlength="50">
        <?php if ($fieldValue('language') !== ''): ?>
            <option value="<?= patientEscape($fieldValue('language')) ?>" selected><?= patientEscape($fieldValue('language')) ?></option>
        <?php endif; ?>
    </select>
    <small class="form-text text-muted">Pilih dari daftar atau ketik bahasa baru.</small>
</div>
<div class="mb-3">
    <label for="ethnic<?= $formSuffix ?>" class="form-label">Etnis/Suku Bangsa</label>
    <select name="ethnic" id="ethnic<?= $formSuffix ?>" class="form-select patient-select2-distinct" data-field="ethnic" data-maxlength="20">
        <?php if ($fieldValue('ethnic') !== ''): ?>
            <option value="<?= patientEscape($fieldValue('ethnic')) ?>" selected><?= patientEscape($fieldValue('ethnic')) ?></option>
        <?php endif; ?>
    </select>
    <small class="form-text text-muted">Pilih dari daftar atau ketik etnis baru.</small>
</div>
<div class="mb-3">
    <label for="citizenshipStatus<?= $formSuffix ?>" class="form-label">Status Warga Negara <span class="text-danger">*</span></label>
    <select name="citizenshipStatus" id="citizenshipStatus<?= $formSuffix ?>" class="form-select" required>
        <option value="WNI"<?= $fieldValue('citizenshipStatus', 'WNI') === 'WNI' ? ' selected' : '' ?>>WNI</option>
        <option value="WNA"<?= $fieldValue('citizenshipStatus') === 'WNA' ? ' selected' : '' ?>>WNA</option>
    </select>
</div>

<!-- ---------- Alamat ---------- -->
<h6 class="fw-bold mt-4 mb-3"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i> Alamat</h6>
<div class="patient-region-fields"
     data-province-id="<?= (int)($formData['provinceId'] ?? 0) ?>"
     data-city-id="<?= (int)($formData['cityId'] ?? 0) ?>"
     data-district-id="<?= (int)($formData['districtId'] ?? 0) ?>"
     data-village-id="<?= (int)($formData['villageId'] ?? 0) ?>">
    <div class="mb-3">
        <label for="provinceId<?= $formSuffix ?>" class="form-label">Provinsi</label>
        <select name="provinceId" id="provinceId<?= $formSuffix ?>" class="form-select patient-region" data-level="province">
            <option value="">Pilih provinsi</option>
        </select>
    </div>
    <div class="mb-3">
        <label for="cityId<?= $formSuffix ?>" class="form-label">Kab/Kota</label>
        <select name="cityId" id="cityId<?= $formSuffix ?>" class="form-select patient-region" data-level="city" disabled>
            <option value="">Pilih kabupaten/kota</option>
        </select>
    </div>
    <div class="mb-3">
        <label for="districtId<?= $formSuffix ?>" class="form-label">Kecamatan</label>
        <select name="districtId" id="districtId<?= $formSuffix ?>" class="form-select patient-region" data-level="district" disabled>
            <option value="">Pilih kecamatan</option>
        </select>
    </div>
    <div class="mb-3">
        <label for="villageId<?= $formSuffix ?>" class="form-label">Desa/Kelurahan</label>
        <select name="villageId" id="villageId<?= $formSuffix ?>" class="form-select patient-region" data-level="village" disabled>
            <option value="">Pilih desa/kelurahan</option>
        </select>
    </div>
</div>
<div class="mb-3">
    <label for="rt<?= $formSuffix ?>" class="form-label">RT</label>
    <input type="text" name="rt" id="rt<?= $formSuffix ?>" class="form-control" maxlength="3" value="<?= patientEscape($fieldValue('rt')) ?>">
</div>
<div class="mb-3">
    <label for="rw<?= $formSuffix ?>" class="form-label">RW</label>
    <input type="text" name="rw" id="rw<?= $formSuffix ?>" class="form-control" maxlength="3" value="<?= patientEscape($fieldValue('rw')) ?>">
</div>
<div class="mb-3">
    <label for="postalCode<?= $formSuffix ?>" class="form-label">Kode Pos</label>
    <input type="text" name="postalCode" id="postalCode<?= $formSuffix ?>" class="form-control patient-numeric" maxlength="5" inputmode="numeric" pattern="[0-9]*" value="<?= patientEscape($fieldValue('postalCode')) ?>">
</div>
<div class="mb-3">
    <label for="address<?= $formSuffix ?>" class="form-label">Alamat</label>
    <input type="text" name="address" id="address<?= $formSuffix ?>" class="form-control" maxlength="65535" value="<?= patientEscape($fieldValue('address')) ?>">
    <small class="form-text text-muted">Informasi alamat selengkapnya: nomor rumah, gang, atau lantai.</small>
</div>

<!-- ---------- Status Rekam Medis ---------- -->
<h6 class="fw-bold mt-4 mb-3"><i class="bi bi-clipboard2-pulse me-1" aria-hidden="true"></i> Status Rekam Medis</h6>
<div class="mb-3">
    <label for="medicalRecordStatus<?= $formSuffix ?>" class="form-label">Status <span class="text-danger">*</span></label>
    <select name="medicalRecordStatus" id="medicalRecordStatus<?= $formSuffix ?>" class="form-select" required>
        <?php foreach (patientMedicalRecordStatuses() as $status): ?>
            <option value="<?= patientEscape($status) ?>"<?= $fieldValue('medicalRecordStatus', 'Terdaftar') === $status ? ' selected' : '' ?>><?= patientEscape($status) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label for="oldMedicalRecord<?= $formSuffix ?>" class="form-label">No.RM Lama</label>
    <select name="oldMedicalRecord" id="oldMedicalRecord<?= $formSuffix ?>" class="form-select patient-select2-old">
        <?php if ($fieldValue('oldMedicalRecord') !== ''): ?>
            <option value="<?= patientEscape($fieldValue('oldMedicalRecord')) ?>" selected><?= patientEscape($fieldValue('oldMedicalRecord')) ?></option>
        <?php endif; ?>
    </select>
</div>
<div class="mb-3">
    <label for="kkNumber<?= $formSuffix ?>" class="form-label">No.Kartu Keluarga (KK)</label>
    <input type="text" name="kkNumber" id="kkNumber<?= $formSuffix ?>" class="form-control patient-numeric" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" value="<?= patientEscape($fieldValue('kkNumber')) ?>">
</div>
<div class="mb-3">
    <label for="kkName<?= $formSuffix ?>" class="form-label">Nama Kepala Keluarga</label>
    <input type="text" name="kkName" id="kkName<?= $formSuffix ?>" class="form-control" maxlength="50" value="<?= patientEscape($fieldValue('kkName')) ?>">
</div>

<!-- ---------- Lampiran ---------- -->
<h6 class="fw-bold mt-4 mb-3"><i class="bi bi-paperclip me-1" aria-hidden="true"></i> Lampiran</h6>
<div class="mb-3">
    <label for="photo<?= $formSuffix ?>" class="form-label">Foto Pasien</label>
    <?php if (!empty($formData['photo']) && !empty($formData['patientId'])): ?>
        <div class="mb-2 small">
            Foto saat ini: <a href="_Page/Pasien/Foto.php?id=<?= (int)$formData['patientId'] ?>" target="_blank" rel="noopener">Lihat Foto</a>
        </div>
    <?php endif; ?>
    <input type="file" name="photo" id="photo<?= $formSuffix ?>" class="d-none" accept=".jpg,.jpeg,.png,.gif,.webp">
    <div class="dropzone-patient" role="button" tabindex="0" data-default-text="<?= patientEscape($photoText) ?>">
        <i class="bi bi-cloud-upload" aria-hidden="true"></i>
        <div class="patient-photo-text"><?= patientEscape($photoText) ?></div>
    </div>
    <small class="form-text text-muted">Format JPG, PNG, GIF, atau WEBP; maksimal 2 MB.</small>
</div>
