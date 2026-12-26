<?php
/**
 * FormFields.php
 * Field form hasil pemeriksaan yang dipakai bersama oleh form tambah dan form edit, serta input hasil
 * sesuai tipe hasil referensi. Field disusun vertikal. Logika interaksi ditangani ObservationResume.js.
 */

// ---------- Input hasil pemeriksaan sesuai resultType referensi ----------
// $value adalah nilai tersimpan (format database) untuk isian awal; $prefix membedakan id form tambah/edit.
function observationResumeRenderResultField(?array $reference, string $prefix, $value = null): void
{
    $id = observationEscape($prefix . '_resultValue');
    if (!$reference) {
        echo '<input type="text" class="form-control" id="' . $id . '" value="" placeholder="Pilih jenis pemeriksaan terlebih dahulu" disabled>';
        return;
    }
    $type = (string) $reference['resultType'];
    $unit = trim((string) ($reference['unitName'] ?? ''));
    $value = $value === null ? '' : (string) $value;

    if ($type === 'Numeric' || $type === 'Decimal') {
        $decimals = $type === 'Numeric' ? 0 : 2;
        echo '<div class="input-group">'
            . '<input type="text" class="form-control observation-resume-number" id="' . $id . '" name="resultValue"'
            . ' inputmode="' . ($decimals ? 'decimal' : 'numeric') . '" maxlength="22" data-decimals="' . $decimals . '"'
            . ' value="' . observationEscape(observationFormatInputNumber($value)) . '" placeholder="0" required>'
            . ($unit !== '' ? '<span class="input-group-text">' . observationEscape($unit) . '</span>' : '')
            . '</div>'
            . '<small class="form-text text-muted">' . ($decimals
                ? 'Angka desimal: titik pemisah ribuan, koma untuk desimal (maks. 2 angka).'
                : 'Angka bulat dengan titik pemisah ribuan.') . '</small>';
        return;
    }
    if ($type === 'Boolean' || $type === 'Coded') {
        if ($type === 'Boolean') {
            $options = observationResumeBooleanValues();
        } else {
            $options = [];
            foreach (observationResumeCodedValues((int) $reference['observationReferenceId']) as $coded) {
                $options[(string) $coded] = (string) $coded;
            }
        }
        echo '<select class="form-select" id="' . $id . '" name="resultValue" required>'
            . '<option value="">Pilih Hasil</option>';
        foreach ($options as $optionValue => $label) {
            echo '<option value="' . observationEscape($optionValue) . '"' . ((string) $optionValue === $value ? ' selected' : '') . '>'
                . observationEscape($label) . '</option>';
        }
        echo '</select>';
        if (!$options) {
            echo '<small class="form-text text-danger">Referensi pemeriksaan ini belum memiliki pilihan hasil (referensi coded).</small>';
        }
        return;
    }
    echo '<textarea class="form-control" id="' . $id . '" name="resultValue" rows="3" placeholder="Tuliskan hasil pemeriksaan" required>'
        . observationEscape($value) . '</textarea>';
}

// ---------- Nilai tersimpan pada kolom yang sesuai tipe hasil referensi saat ini ----------
function observationResumeStoredValue(array $data, string $type)
{
    switch ($type) {
        case 'Numeric':
            return $data['resultNumeric'];
        case 'Decimal':
            return $data['resultDecimal'];
        case 'Coded':
        case 'Boolean':
            return $data['resultCoded'];
        default:
            return $data['resultText'];
    }
}

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function observationResumeRenderFormFields(string $prefix, array $data = []): void
{
    $id = static function (string $field) use ($prefix): string {
        return observationEscape($prefix . '_' . $field);
    };
    $isEdit = $prefix === 'edit';
    $hasSatusehatCode = trim((string) ($data['satuSehatCode'] ?? '')) !== '';

    // ---------- Kategori dan referensi (referensi lama pada edit tetap tampil walau tidak aktif) ----------
    try {
        $categories = observationResumeCategories();
    } catch (Throwable $exception) {
        error_log('[Observation Resume form categories] ' . $exception->getMessage());
        $categories = [];
    }
    $currentCategory = (string) ($data['categoryName'] ?? '');
    if ($currentCategory !== '' && !in_array($currentCategory, $categories, true)) {
        $categories[] = $currentCategory;
    }
    $references = [];
    $reference = null;
    if ($isEdit) {
        try {
            $references = observationResumeReferencesByCategory($currentCategory);
            $reference = observationResumeGetReference((int) $data['observationReferenceId']);
        } catch (Throwable $exception) {
            error_log('[Observation Resume form references] ' . $exception->getMessage());
        }
        $listed = array_map('intval', array_column($references, 'observationReferenceId'));
        if (!in_array((int) $data['observationReferenceId'], $listed, true)) {
            $references[] = [
                'observationReferenceId' => $data['observationReferenceId'],
                'observationName'        => $data['observationName'] . ' (tidak aktif)',
            ];
        }
    }

    // ---------- Kunjungan (tambah: dipilih setelah pasien) ----------
    // Waktu periksa default: sekarang pada zona waktu pengguna; edit: waktu tersimpan
    $now = new DateTimeImmutable('now', observationUserTimezone());
    $observationDate = $isEdit ? observationResumeFormatDate($data['observationAt'], 'Y-m-d') : $now->format('Y-m-d');
    $observationTime = $isEdit ? observationResumeFormatDate($data['observationAt'], 'H:i') : $now->format('H:i');

    // ---------- Edit: hasil lama tidak cocok dengan tipe hasil referensi terbaru ----------
    $storedValue = null;
    $typeChanged = false;
    if ($isEdit && $reference) {
        $storedValue = observationResumeStoredValue($data, (string) $reference['resultType']);
        $typeChanged = $storedValue === null || (string) $storedValue === '';
    }
    ?>
    <div class="row g-3">
        <!-- ========== Pasien dan Kunjungan ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mb-0">Pasien dan Kunjungan</h6>
        </div>
        <?php if ($isEdit): ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patient') ?>">Pasien</label>
                <input type="text" class="form-control" id="<?= $id('patient') ?>" value="<?= observationEscape($data['noMedicalRecord'] . ' - ' . $data['patientName']) ?>" readonly>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounter') ?>">Kunjungan</label>
                <input type="text" class="form-control" id="<?= $id('encounter') ?>" value="<?= observationEscape(observationResumeEncounterLabel($data['registrationDatetime'], $data['destination'])) ?>" readonly>
                <small class="form-text text-muted">Pasien dan kunjungan tidak dapat diubah.</small>
            </div>
        <?php else: ?>
            <div class="col-12">
                <input type="hidden" name="patientId" class="observation-resume-patient-id" value="">
                <label class="form-label" for="<?= $id('noMedicalRecord') ?>">Pasien <span class="text-danger">*</span></label>
                <select class="form-select observation-resume-select-patient" id="<?= $id('noMedicalRecord') ?>" name="noMedicalRecord" required></select>
                <small class="form-text text-muted">Cari berdasarkan nama, NIK, atau No.RM pasien.</small>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounterId') ?>">Kunjungan <span class="text-danger">*</span></label>
                <select class="form-select observation-resume-select-encounter" id="<?= $id('encounterId') ?>" name="encounterId" required disabled>
                    <option value="">Pilih pasien terlebih dahulu</option>
                </select>
                <small class="form-text text-muted">Daftar kunjungan mengikuti pasien yang dipilih.</small>
            </div>
        <?php endif; ?>

        <!-- ========== Pemeriksaan ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mb-0 mt-2">Pemeriksaan</h6>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('categoryName') ?>">Kategori Pemeriksaan <span class="text-danger">*</span></label>
            <select class="form-select observation-resume-select-category" id="<?= $id('categoryName') ?>" name="categoryName" required>
                <option value="">Pilih Kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= observationEscape($category) ?>"<?= (string) $category === $currentCategory ? ' selected' : '' ?>><?= observationEscape($category) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('observationReferenceId') ?>">Jenis Pemeriksaan <span class="text-danger">*</span></label>
            <select class="form-select observation-resume-select-reference" id="<?= $id('observationReferenceId') ?>" name="observationReferenceId" required<?= $isEdit ? '' : ' disabled' ?>>
                <option value=""><?= $isEdit ? 'Pilih Jenis Pemeriksaan' : 'Pilih kategori terlebih dahulu' ?></option>
                <?php foreach ($references as $item): ?>
                    <option value="<?= (int) $item['observationReferenceId'] ?>"<?= (int) $item['observationReferenceId'] === (int) ($data['observationReferenceId'] ?? 0) ? ' selected' : '' ?>><?= observationEscape($item['observationName']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicalPersonelId') ?>">Tenaga Medis <span class="text-danger">*</span></label>
            <select class="form-select observation-resume-select-personel" id="<?= $id('medicalPersonelId') ?>" name="medicalPersonelId" required>
                <?php if (!empty($data['medicalPersonelId'])): ?>
                    <option value="<?= (int) $data['medicalPersonelId'] ?>" selected><?= observationEscape(observationResumePersonelName($data)) ?></option>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="<?= $id('observationDate') ?>">Tanggal Pemeriksaan <span class="text-danger">*</span></label>
            <input type="date" class="form-control observation-resume-date" id="<?= $id('observationDate') ?>" name="observationDate" value="<?= observationEscape($observationDate) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="<?= $id('observationTime') ?>">Jam Pemeriksaan <span class="text-danger">*</span></label>
            <input type="time" class="form-control observation-resume-time" id="<?= $id('observationTime') ?>" name="observationTime" value="<?= observationEscape($observationTime) ?>" required>
        </div>
        <div class="col-12">
            <small class="form-text text-muted d-block mt-n2">Zona waktu <?= observationEscape(observationUserTimezone()->getName()) ?>. Waktu pemeriksaan tidak boleh sebelum waktu pendaftaran kunjungan.</small>
        </div>

        <!-- ========== Hasil ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mb-0 mt-2">Hasil Pemeriksaan</h6>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('resultValue') ?>">Hasil <span class="text-danger">*</span></label>
            <div class="observation-resume-result" data-prefix="<?= observationEscape($prefix) ?>">
                <?php observationResumeRenderResultField($reference, $prefix, $typeChanged ? null : $storedValue); ?>
            </div>
            <?php if ($typeChanged): ?>
                <div class="alert alert-warning small mt-2 mb-0">
                    Tipe hasil referensi pemeriksaan sudah berubah sejak data disimpan. Hasil lama:
                    <b><?= observationEscape(trim(implode(' ', array_filter([
                        $data['resultNumeric'] !== null ? observationNumber($data['resultNumeric']) : '',
                        $data['resultDecimal'] !== null ? observationNumber($data['resultDecimal']) : '',
                        (string) ($data['resultCoded'] ?? ''),
                        (string) ($data['resultText'] ?? ''),
                    ], static fn($item): bool => $item !== ''))) ?: '-') ?></b>. Isi ulang hasil sesuai tipe terbaru.
                </div>
            <?php endif; ?>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('OtherDetail') ?>">Keterangan</label>
            <textarea class="form-control" id="<?= $id('OtherDetail') ?>" name="OtherDetail" rows="3" placeholder="Keterangan lain yang perlu dicatat"><?= observationEscape($data['OtherDetail'] ?? '') ?></textarea>
        </div>

        <!-- ========== SATUSEHAT ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('satuSehatCode') ?>">ID Observation</label>
            <input type="text" class="form-control observation-resume-satusehat-code" id="<?= $id('satuSehatCode') ?>" name="satuSehatCode" maxlength="50" value="<?= observationEscape($data['satuSehatCode'] ?? '') ?>" data-original="<?= observationEscape($data['satuSehatCode'] ?? '') ?>">
            <div class="form-check mt-2">
                <input class="form-check-input observation-resume-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat">
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasSatusehatCode ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource Observation</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted">Jika dicentang, ID Observation dikosongkan dan diisi otomatis dari SATUSEHAT<?= $hasSatusehatCode ? ' (ID yang sudah ada tetap dipakai untuk pembaruan)' : '' ?>. Jika tidak, data tidak dikirim dan ID Observation dapat diisi manual.</small>
        </div>
    </div>
    <?php
}
