<?php
/**
 * FormFields.php
 * Field form diagnosis yang dipakai bersama oleh form tambah dan form edit. Field disusun vertikal.
 * Logika interaksi (Select2, kunjungan, versi ICD, checkbox SATUSEHAT) ditangani ConditionResume.js.
 */

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function conditionRenderFormFields(string $prefix, array $data = []): void
{
    $id = static function (string $field) use ($prefix): string {
        return conditionEscape($prefix . '_' . $field);
    };
    $isEdit = $prefix === 'edit';
    $hasConditionId = trim((string) ($data['idCondition'] ?? '')) !== '';

    // ---------- Versi ICD dari tabel icd (versi tersimpan tetap tampil walau tidak ada lagi) ----------
    try {
        $versions = conditionAvailableIcdVersions();
    } catch (Throwable $exception) {
        error_log('[Condition Resume form ICD versions] ' . $exception->getMessage());
        $versions = [];
    }
    $currentVersion = (string) ($data['icdVersion'] ?? '');
    if ($currentVersion !== '' && !in_array($currentVersion, $versions, true)) {
        $versions[] = $currentVersion;
    }
    $icdFound = !empty($data['icdId']);
    $select = static function (string $name, array $options, string $current, string $placeholder) use ($id): void {
        echo '<select class="form-select" id="' . $id($name) . '" name="' . conditionEscape($name) . '" required>'
            . '<option value="">' . conditionEscape($placeholder) . '</option>';
        foreach ($options as $value => $label) {
            echo '<option value="' . conditionEscape($value) . '"' . ((string) $value === $current ? ' selected' : '') . '>' . conditionEscape($label) . '</option>';
        }
        echo '</select>';
    };
    ?>
    <div class="row g-3">
        <!-- ========== Pasien dan Kunjungan ========== -->
        <?php if ($isEdit): ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patient') ?>">Pasien</label>
                <input type="text" class="form-control" id="<?= $id('patient') ?>" value="<?= conditionEscape($data['noMedicalRecord'] . ' - ' . $data['patientName']) ?>" readonly>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounter') ?>">Kunjungan</label>
                <input type="text" class="form-control" id="<?= $id('encounter') ?>" value="<?= conditionEscape(conditionEncounterLabel($data['registrationDatetime'], $data['destination'])) ?>" readonly>
                <small class="form-text text-muted">Pasien dan kunjungan tidak dapat diubah karena berpengaruh pada data SATUSEHAT.</small>
            </div>
        <?php else: ?>
            <div class="col-12">
                <input type="hidden" name="patientId" class="condition-resume-patient-id" value="">
                <label class="form-label" for="<?= $id('noMedicalRecord') ?>">Pasien <span class="text-danger">*</span></label>
                <select class="form-select condition-resume-select-patient" id="<?= $id('noMedicalRecord') ?>" name="noMedicalRecord" required></select>
                <small class="form-text text-muted">Cari berdasarkan nama, NIK, atau No.RM pasien.</small>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounterId') ?>">Kunjungan <span class="text-danger">*</span></label>
                <select class="form-select condition-resume-select-encounter" id="<?= $id('encounterId') ?>" name="encounterId" required disabled>
                    <option value="">Pilih pasien terlebih dahulu</option>
                </select>
                <small class="form-text text-muted">Daftar kunjungan mengikuti pasien yang dipilih.</small>
            </div>
        <?php endif; ?>

        <!-- ========== Diagnosis ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicalPersonelId') ?>">Dokter <span class="text-danger">*</span></label>
            <select class="form-select condition-resume-select-doctor" id="<?= $id('medicalPersonelId') ?>" name="medicalPersonelId" required>
                <?php if (!empty($data['medicalPersonelId'])): ?>
                    <option value="<?= (int) $data['medicalPersonelId'] ?>" selected><?= conditionEscape(conditionDoctorName($data)) ?></option>
                <?php endif; ?>
            </select>
            <small class="form-text text-muted">Dokter yang menegakkan diagnosis (Dokter Umum atau Dokter Spesialis).</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('category') ?>">Kategori Diagnosis <span class="text-danger">*</span></label>
            <?php $select('category', conditionCategories(), (string) ($data['category'] ?? ''), 'Pilih Kategori'); ?>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('icdVersion') ?>">Versi ICD <span class="text-danger">*</span></label>
            <select class="form-select condition-resume-select-version" id="<?= $id('icdVersion') ?>" name="icdVersion" required>
                <option value="">Pilih Versi ICD</option>
                <?php foreach ($versions as $version): ?>
                    <option value="<?= conditionEscape($version) ?>"<?= (string) $version === $currentVersion ? ' selected' : '' ?>><?= conditionEscape($version) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Saat ini SATUSEHAT Condition hanya menerima ICD10.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('icdId') ?>">Kode Diagnosis <span class="text-danger">*</span></label>
            <select class="form-select condition-resume-select-icd" id="<?= $id('icdId') ?>" name="icdId" required<?= $currentVersion === '' ? ' disabled' : '' ?>>
                <?php if ($isEdit && $icdFound): ?>
                    <option value="<?= (int) $data['icdId'] ?>" selected><?= conditionEscape($data['icdCode'] . ' - ' . $data['icdDescription']) ?></option>
                <?php endif; ?>
            </select>
            <?php if ($isEdit && !$icdFound): ?>
                <small class="form-text text-danger">Kode tersimpan (<?= conditionEscape($data['icdCode']) ?>) sudah tidak ada di referensi ICD. Pilih ulang kode diagnosis.</small>
            <?php else: ?>
                <small class="form-text text-muted">Pilih versi ICD terlebih dahulu, lalu cari kode atau deskripsi diagnosis.</small>
            <?php endif; ?>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('caseStatus') ?>">Status Kasus <span class="text-danger">*</span></label>
            <?php $select('caseStatus', conditionCaseStatuses(), (string) ($data['caseStatus'] ?? ''), 'Pilih Status Kasus'); ?>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('certaintyStatus') ?>">Status Kepastian <span class="text-danger">*</span></label>
            <?php $select('certaintyStatus', conditionCertaintyStatuses(), (string) ($data['certaintyStatus'] ?? ''), 'Pilih Status Kepastian'); ?>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('diagnosisText') ?>">Keterangan Dokter</label>
            <textarea class="form-control" id="<?= $id('diagnosisText') ?>" name="diagnosisText" rows="3" maxlength="2000" placeholder="Pernyataan bebas dokter tentang diagnosis (opsional)"><?= conditionEscape($data['diagnosisText'] ?? '') ?></textarea>
        </div>

        <!-- ========== SATUSEHAT ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('idCondition') ?>">ID Condition</label>
            <input type="text" class="form-control condition-resume-condition-id" id="<?= $id('idCondition') ?>" name="idCondition" maxlength="50" value="<?= conditionEscape($data['idCondition'] ?? '') ?>" data-original="<?= conditionEscape($data['idCondition'] ?? '') ?>">
            <div class="form-check mt-2">
                <input class="form-check-input condition-resume-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat">
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasConditionId ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource Condition</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted">Jika dicentang, ID Condition dikosongkan dan diisi otomatis dari SATUSEHAT<?= $hasConditionId ? ' (ID yang sudah ada tetap dipakai untuk pembaruan)' : '' ?>. Jika tidak, data tidak dikirim dan ID Condition dapat diisi manual.</small>
        </div>
    </div>
    <?php
}
