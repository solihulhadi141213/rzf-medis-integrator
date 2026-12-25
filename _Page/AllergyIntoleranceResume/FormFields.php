<?php
/**
 * FormFields.php
 * Menampilkan field form alergi yang dipakai bersama oleh form tambah dan form edit.
 * Field disusun vertikal (label di atas kontrol). Logika interaksi ditangani AllergyIntoleranceResume.js.
 */

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function allergyRenderFormFields(string $prefix, array $data = []): void
{
    $value = static function (string $field) use ($data): string {
        return allergyEscape($data[$field] ?? '');
    };
    $id = static function (string $field) use ($prefix): string {
        return allergyEscape($prefix . '_' . $field);
    };
    $isEdit = $prefix === 'edit';
    $hasSatusehatCode = trim((string) ($data['satuSehatCode'] ?? '')) !== '';

    // Kategori: distinct dari tabel allergen, ditambah kategori data yang sedang diedit bila belum ada
    try {
        $categories = allergyReferenceCategories();
    } catch (Throwable $exception) {
        error_log('[Allergy form categories] ' . $exception->getMessage());
        $categories = [];
    }
    $currentCategory = (string) ($data['allergenCategory'] ?? '');
    if ($currentCategory !== '' && !in_array($currentCategory, $categories, true)) {
        $categories[] = $currentCategory;
    }

    // Kunjungan milik pasien yang sedang diedit
    $encounters = [];
    if ($isEdit && !empty($data['patientId'])) {
        try {
            $encounters = allergyPatientEncounters((int) $data['patientId']);
        } catch (Throwable $exception) {
            error_log('[Allergy form encounters] ' . $exception->getMessage());
        }
    }
    ?>
    <div class="row g-3">
        <!-- ========== Pasien dan Kunjungan ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mb-0">Pasien dan Kunjungan</h6>
        </div>
        <div class="col-12">
            <input type="hidden" name="patientId" class="allergy-patient-id" value="<?= $value('patientId') ?>">
            <label class="form-label" for="<?= $id('noMedicalRecord') ?>">No.RM <span class="text-danger">*</span></label>
            <select class="form-select allergy-select-patient" id="<?= $id('noMedicalRecord') ?>" name="noMedicalRecord" required>
                <?php if (!empty($data['patientId'])): ?>
                    <option value="<?= $value('noMedicalRecord') ?>" selected><?= allergyEscape($data['noMedicalRecord'] . ' - ' . $data['patientName']) ?></option>
                <?php endif; ?>
            </select>
            <small class="form-text text-muted">Cari berdasarkan nama, NIK, atau No.RM pasien.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('name') ?>">Nama Pasien</label>
            <input type="text" class="form-control allergy-patient-name" id="<?= $id('name') ?>" name="name" value="<?= $value('patientName') ?>" readonly>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('encounterId') ?>">Tanggal Kunjungan <span class="text-danger">*</span></label>
            <select class="form-select allergy-select-encounter" id="<?= $id('encounterId') ?>" name="encounterId" required<?= empty($data['patientId']) ? ' disabled' : '' ?>>
                <option value=""><?= empty($data['patientId']) ? 'Pilih pasien terlebih dahulu' : 'Pilih Kunjungan' ?></option>
                <?php foreach ($encounters as $encounter): ?>
                    <option value="<?= (int) $encounter['encounterId'] ?>"<?= (int) $encounter['encounterId'] === (int) ($data['encounterId'] ?? 0) ? ' selected' : '' ?>>
                        <?= allergyEscape(allergyEncounterLabel($encounter['registrationDatetime'], $encounter['destination'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Daftar kunjungan mengikuti pasien yang dipilih.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicalPersonelId') ?>">Dokter <span class="text-danger">*</span></label>
            <select class="form-select allergy-select-personel" id="<?= $id('medicalPersonelId') ?>" name="medicalPersonelId" required>
                <?php if (!empty($data['medicalPersonelId'])): ?>
                    <option value="<?= (int) $data['medicalPersonelId'] ?>" selected><?= allergyEscape($data['medicalPersonelName']) ?></option>
                <?php endif; ?>
            </select>
        </div>

        <!-- ========== Allergen ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mb-0 mt-2">Allergen</h6>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('allergenCategory') ?>">Kategori Allergen <span class="text-danger">*</span></label>
            <select class="form-select allergy-select-category" id="<?= $id('allergenCategory') ?>" name="allergenCategory" required>
                <option value="">Pilih Kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= allergyEscape($category) ?>"<?= $category === $currentCategory ? ' selected' : '' ?>><?= allergyEscape(allergyCategoryLabel($category)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('allergenName') ?>">Nama Allergen <span class="text-danger">*</span></label>
            <select class="form-select allergy-select-allergen" id="<?= $id('allergenName') ?>" name="allergenName" required<?= $currentCategory === '' ? ' disabled' : '' ?>>
                <?php if (($data['allergenName'] ?? '') !== ''): ?>
                    <option value="<?= $value('allergenName') ?>" selected><?= $value('allergenName') ?></option>
                <?php endif; ?>
            </select>
            <small class="form-text text-muted">Pilih allergen yang tersedia atau ketik nama allergen baru.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('allergenCode') ?>">Kode Allergen <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="<?= $id('allergenCode') ?>" name="allergenCode" maxlength="255" value="<?= $value('allergenCode') ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('allergenDisplay') ?>"><i>Display</i> Allergen <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="<?= $id('allergenDisplay') ?>" name="allergenDisplay" maxlength="255" value="<?= $value('allergenDisplay') ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('allergenSystem') ?>"><i>System</i> Allergen</label>
            <input type="url" class="form-control" id="<?= $id('allergenSystem') ?>" name="allergenSystem" value="<?= $value('allergenSystem') ?>" placeholder="http://snomed.info/sct">
        </div>

        <!-- ========== Status dan Deskripsi ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mb-0 mt-2">Status dan Deskripsi</h6>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('clinicalStatus') ?>">Status Klinis <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('clinicalStatus') ?>" name="clinicalStatus" required>
                <option value="">Pilih Status Klinis</option>
                <?php foreach (allergyClinicalStatuses() as $code => $item): ?>
                    <option value="<?= allergyEscape($code) ?>"<?= $code === ($data['clinicalStatus'] ?? '') ? ' selected' : '' ?>><?= allergyEscape($item[0] . ' (' . $code . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('verificationStatus') ?>">Status Verifikasi <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('verificationStatus') ?>" name="verificationStatus" required>
                <option value="">Pilih Status Verifikasi</option>
                <?php foreach (allergyVerificationStatuses() as $code => $item): ?>
                    <option value="<?= allergyEscape($code) ?>"<?= $code === ($data['verificationStatus'] ?? '') ? ' selected' : '' ?>><?= allergyEscape($item[0] . ' (' . $code . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('allergyDescription') ?>">Deskripsi Alergi</label>
            <textarea class="form-control" id="<?= $id('allergyDescription') ?>" name="allergyDescription" rows="3" placeholder="Penjelasan gejala alergi"><?= $value('allergyDescription') ?></textarea>
        </div>

        <!-- ========== SATUSEHAT ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('satuSehatCode') ?>">ID Allergy</label>
            <input type="text" class="form-control allergy-satusehat-code" id="<?= $id('satuSehatCode') ?>" name="satuSehatCode" maxlength="255" value="<?= $value('satuSehatCode') ?>" data-original="<?= $value('satuSehatCode') ?>">
            <div class="form-check mt-2">
                <input class="form-check-input allergy-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat">
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasSatusehatCode ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource AllergyIntolerance</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted">Jika dicentang, ID Allergy dikosongkan dan diisi otomatis dari SATUSEHAT<?= $hasSatusehatCode ? ' (ID yang sudah ada tetap dipakai untuk pembaruan)' : '' ?>. Jika tidak, ID Allergy dapat diisi manual.</small>
        </div>
    </div>
    <?php
}
