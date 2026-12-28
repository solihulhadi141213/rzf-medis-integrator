<?php
/**
 * FormFields.php
 * Field form clinical impression yang dipakai bersama oleh form tambah dan form edit. Field disusun vertikal.
 * Logika interaksi (Select2, kunjungan, alert informasi, isi kategori dari referensi, baris investigasi,
 * checkbox SATUSEHAT) ditangani ClinicalImpressionResume.js.
 */

// ---------- Satu baris investigasi; $row kosong untuk template ----------
// ID resource dikirim lewat input tersembunyi `inv_resource_id[]` agar urutan array selalu sejajar dengan
// `inv_type[]` dan `inv_keterangan[]`, baik resource dipilih lewat Select2 maupun diketik manual.
function clinicalImpressionResumeRenderInvestigationRow(array $row = [], string $label = ''): void
{
    $type = (string) ($row['resource_type'] ?? '');
    $resourceId = (string) ($row['resource_id'] ?? '');
    $isManual = $type === 'DiagnosticReport';
    ?>
    <div class="ci-resume-inv-row border rounded p-2 mb-2">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <small class="fw-semibold ci-resume-inv-number">Investigasi</small>
            <button type="button" class="btn btn-sm btn-outline-danger ci-resume-inv-remove" title="Hapus baris investigasi" aria-label="Hapus baris investigasi">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <div class="mb-2">
            <label class="form-label small mb-1">Tipe Resource <span class="text-danger">*</span></label>
            <select class="form-select ci-resume-inv-type" name="inv_type[]">
                <option value="">Pilih Tipe Resource</option>
                <?php foreach (clinicalImpressionResumeInvestigationTypes() as $value => $text): ?>
                    <option value="<?= clinicalImpressionResumeEscape($value) ?>"<?= $value === $type ? ' selected' : '' ?>><?= clinicalImpressionResumeEscape($text) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <input type="hidden" class="ci-resume-inv-resource" name="inv_resource_id[]" value="<?= clinicalImpressionResumeEscape($resourceId) ?>">
        <div class="mb-2 ci-resume-inv-source<?= ($type === '' || $isManual) ? ' d-none' : '' ?>">
            <label class="form-label small mb-1">Resource <span class="text-danger">*</span></label>
            <div class="ci-resume-select2">
                <select class="form-select ci-resume-inv-select">
                    <?php if (!$isManual && $resourceId !== ''): ?>
                        <option value="<?= clinicalImpressionResumeEscape($resourceId) ?>" selected><?= clinicalImpressionResumeEscape($label !== '' ? $label : $resourceId) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <small class="form-text text-muted">Data pasien dan kunjungan ini yang sudah memiliki ID SATUSEHAT.</small>
        </div>
        <div class="mb-2 ci-resume-inv-manual-wrap<?= $isManual ? '' : ' d-none' ?>">
            <label class="form-label small mb-1">Resource ID DiagnosticReport <span class="text-danger">*</span></label>
            <input type="text" class="form-control ci-resume-inv-manual" maxlength="255" value="<?= $isManual ? clinicalImpressionResumeEscape($resourceId) : '' ?>" placeholder="ID resource DiagnosticReport SATUSEHAT">
            <small class="form-text text-muted">Input manual sementara, karena fitur DiagnosticReport belum tersedia.</small>
        </div>
        <div>
            <label class="form-label small mb-1">Keterangan <span class="text-danger">*</span></label>
            <input type="text" class="form-control ci-resume-inv-note" name="inv_keterangan[]" maxlength="1000" value="<?= clinicalImpressionResumeEscape($row['keterangan'] ?? '') ?>" placeholder="Contoh: Pemeriksaan tekanan darah">
            <small class="form-text text-muted">Kelompok pemeriksaan. Investigasi Observation/DiagnosticReport dengan keterangan sama dikirim dalam satu kelompok.</small>
        </div>
    </div>
    <?php
}

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function clinicalImpressionResumeRenderFormFields(string $prefix, array $data = []): void
{
    $id = static function (string $field) use ($prefix): string {
        return clinicalImpressionResumeEscape($prefix . '_' . $field);
    };
    $value = static function (string $field) use ($data): string {
        return clinicalImpressionResumeEscape($data[$field] ?? '');
    };
    $isEdit = $prefix === 'edit';
    $hasSatusehatId = trim((string) ($data['SatuSehatCode'] ?? '')) !== '';
    $currentStatus = (string) ($data['status'] ?? clinicalImpressionResumeDefaultStatus());
    $currentPrognosis = (string) ($data['prognosis_code'] ?? '');
    // Form tambah: System kategori terisi SNOMED CT; form edit memakai nilai tersimpan
    $system = $isEdit ? (string) ($data['clinical_impression_system'] ?? '') : clinicalImpressionResumeDefaultSystem();

    // Waktu assesment dalam zona waktu pengguna (tambah: waktu sekarang)
    $timezone = clinicalImpressionResumeUserTimezone();
    $assessment = $isEdit
        ? DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($data['DatetimeAssesment'] ?? ''), new DateTimeZone('UTC'))
        : new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $assessmentDate = $assessment ? $assessment->setTimezone($timezone)->format('Y-m-d') : '';
    $assessmentTime = $assessment ? $assessment->setTimezone($timezone)->format('H:i') : '';
    ?>
    <div class="row g-3">
        <!-- ========== Pasien dan Kunjungan ========== -->
        <?php if ($isEdit): ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patient') ?>">Pasien</label>
                <input type="text" class="form-control" id="<?= $id('patient') ?>" value="<?= clinicalImpressionResumeEscape($data['noMedicalRecord'] . ' - ' . $data['patientName']) ?>" readonly>
                <div class="ci-resume-info mt-2" data-info="pasien" data-id="<?= (int) $data['patientId'] ?>"></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounter') ?>">Kunjungan</label>
                <input type="text" class="form-control" id="<?= $id('encounter') ?>" value="<?= clinicalImpressionResumeEscape(clinicalImpressionResumeEncounterLabel($data['registrationDatetime'], $data['destination'])) ?>" readonly>
                <div class="ci-resume-info mt-2" data-info="kunjungan" data-id="<?= (int) $data['encounterId'] ?>"></div>
                <small class="form-text text-muted">Pasien dan kunjungan tidak dapat diubah karena investigasi dan data SATUSEHAT terikat padanya.</small>
            </div>
        <?php else: ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patientId') ?>">Pasien <span class="text-danger">*</span></label>
                <div class="ci-resume-select2">
                    <select class="form-select ci-resume-select-patient" id="<?= $id('patientId') ?>" name="patientId" required></select>
                </div>
                <small class="form-text text-muted">Cari berdasarkan nama, NIK, atau No.RM pasien.</small>
                <div class="ci-resume-info mt-2" data-info="pasien" data-id=""></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounterId') ?>">Kunjungan <span class="text-danger">*</span></label>
                <select class="form-select ci-resume-select-encounter" id="<?= $id('encounterId') ?>" name="encounterId" required disabled>
                    <option value="">Pilih pasien terlebih dahulu</option>
                </select>
                <div class="ci-resume-info mt-2" data-info="kunjungan" data-id=""></div>
            </div>
        <?php endif; ?>

        <!-- ========== Tenaga Kesehatan ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicalPersonelId') ?>">Tenaga Kesehatan <span class="text-danger">*</span></label>
            <div class="ci-resume-select2">
                <select class="form-select ci-resume-select-personel" id="<?= $id('medicalPersonelId') ?>" name="medicalPersonelId" required>
                    <?php if (!empty($data['medicalPersonelId'])): ?>
                        <option value="<?= (int) $data['medicalPersonelId'] ?>" selected><?= clinicalImpressionResumeEscape($data['personelName'] . (!empty($data['medicalPersonelCategory']) ? ' (' . $data['medicalPersonelCategory'] . ')' : '')) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($isEdit && empty($data['medicalPersonelId'])): ?>
                <small class="form-text text-danger d-block">Tenaga kesehatan tersimpan (<?= clinicalImpressionResumeEscape($data['medicalPersonelName']) ?>) sudah tidak ada. Pilih ulang.</small>
            <?php endif; ?>
            <small class="form-text text-muted">Tenaga kesehatan yang sudah dihapus tidak ditampilkan.</small>
            <div class="ci-resume-info mt-2" data-info="nakes" data-id="<?= (int) ($data['medicalPersonelId'] ?? 0) ?: '' ?>"></div>
        </div>

        <!-- ========== Referensi dan Kategori (opsional, K5; tetap dapat diubah) ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('id_clinical_impression_reference') ?>">Referensi Clinical Impression</label>
            <div class="ci-resume-select2">
                <select class="form-select ci-resume-select-reference" id="<?= $id('id_clinical_impression_reference') ?>" name="id_clinical_impression_reference">
                    <?php if (!empty($data['referenceId'])): ?>
                        <option value="<?= (int) $data['referenceId'] ?>" selected><?= clinicalImpressionResumeEscape($data['referenceName']) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <small class="form-text text-muted">Opsional. Memilih referensi mengisi Nama, Code, Display, dan System di bawah; isian tetap dapat diubah atau diketik sendiri.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('clinical_impression_name') ?>">Nama Clinical Impression</label>
            <input type="text" class="form-control ci-resume-category-name" id="<?= $id('clinical_impression_name') ?>" name="clinical_impression_name" maxlength="255" value="<?= $value('clinical_impression_name') ?>" placeholder="Nama kategori (istilah lokal)">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('clinical_impression_code') ?>">Code Clinical Impression</label>
            <input type="text" class="form-control ci-resume-category-code" id="<?= $id('clinical_impression_code') ?>" name="clinical_impression_code" maxlength="255" pattern="[A-Za-z0-9.\-]+" value="<?= $value('clinical_impression_code') ?>" placeholder="Kode sesuai FHIR">
            <small class="form-text text-muted">Huruf, angka, titik, dan tanda hubung.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('clinical_impression_display') ?>">Display Clinical Impression</label>
            <input type="text" class="form-control ci-resume-category-display" id="<?= $id('clinical_impression_display') ?>" name="clinical_impression_display" maxlength="255" value="<?= $value('clinical_impression_display') ?>" placeholder="Display sesuai FHIR">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('clinical_impression_system') ?>">System Clinical Impression</label>
            <input type="url" class="form-control ci-resume-category-system" id="<?= $id('clinical_impression_system') ?>" name="clinical_impression_system" maxlength="255" value="<?= clinicalImpressionResumeEscape($system) ?>" placeholder="<?= clinicalImpressionResumeEscape(clinicalImpressionResumeDefaultSystem()) ?>">
            <small class="form-text text-muted">Kategori boleh dikosongkan. Bila salah satu diisi, Code, Display, dan System harus lengkap sebelum dikirim ke SATUSEHAT.</small>
        </div>

        <!-- ========== Prognosis (K3) ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('prognosis_code') ?>">Prognosis</label>
            <select class="form-select" id="<?= $id('prognosis_code') ?>" name="prognosis_code">
                <option value="">Pilih Prognosis</option>
                <?php foreach (clinicalImpressionResumePrognoses() as $code => [$label, $display]): ?>
                    <option value="<?= clinicalImpressionResumeEscape($code) ?>"<?= (string) $code === $currentPrognosis ? ' selected' : '' ?>><?= clinicalImpressionResumeEscape($label . ' (' . $display . ')') ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Perkiraan perjalanan penyakit pasien. Boleh dikosongkan saat simpan, tetapi wajib dipilih sebelum dikirim ke SATUSEHAT.</small>
        </div>

        <!-- ========== Waktu Assesment ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('assessment_date') ?>">Tanggal Assesment <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="<?= $id('assessment_date') ?>" name="assessment_date" required value="<?= clinicalImpressionResumeEscape($assessmentDate) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('assessment_time') ?>">Jam Assesment <span class="text-danger">*</span></label>
            <input type="time" class="form-control" id="<?= $id('assessment_time') ?>" name="assessment_time" required value="<?= clinicalImpressionResumeEscape($assessmentTime) ?>">
            <small class="form-text text-muted">Zona waktu <?= clinicalImpressionResumeEscape($timezone->getName()) ?>. Tidak boleh sebelum waktu pendaftaran kunjungan dan tidak boleh di masa depan.</small>
        </div>

        <!-- ========== Investigasi ========== -->
        <div class="col-12">
            <label class="form-label d-block">Investigasi</label>
            <div class="ci-resume-inv-list"
                 data-patient-id="<?= $isEdit ? (int) $data['patientId'] : '' ?>"
                 data-encounter-id="<?= $isEdit ? (int) $data['encounterId'] : '' ?>">
                <?php foreach (($data['investigations'] ?? []) as $investigation): ?>
                    <?php clinicalImpressionResumeRenderInvestigationRow($investigation, (string) ($investigation['label'] ?? '')); ?>
                <?php endforeach; ?>
            </div>
            <template class="ci-resume-inv-template">
                <?php clinicalImpressionResumeRenderInvestigationRow(); ?>
            </template>
            <button type="button" class="btn btn-md btn-outline-primary w-100 ci-resume-inv-add"<?= $isEdit ? '' : ' disabled' ?>>
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Investigasi
            </button>
            <small class="form-text text-muted d-block ci-resume-inv-hint"><?= $isEdit ? '' : 'Pilih pasien dan kunjungan terlebih dahulu. ' ?>Untuk dikirim ke SATUSEHAT, minimal satu investigasi bertipe Observation atau DiagnosticReport. Condition, Procedure, dan AllergyIntolerance tetap disimpan, tetapi dikirim di luar <i>investigation</i> sesuai aturan SATUSEHAT.</small>
        </div>

        <!-- ========== Status ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('status') ?>">Status <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('status') ?>" name="status" required>
                <?php foreach (clinicalImpressionResumeStatuses($isEdit) as $option => $label): ?>
                    <option value="<?= clinicalImpressionResumeEscape($option) ?>"<?= $option === $currentStatus ? ' selected' : '' ?>><?= clinicalImpressionResumeEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- ========== Summary ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('summary') ?>">Summary <span class="text-danger">*</span></label>
            <textarea class="form-control" id="<?= $id('summary') ?>" name="summary" rows="4" maxlength="5000" required placeholder="Ringkasan penilaian klinis"><?= $value('summary') ?></textarea>
            <small class="form-text text-muted">Maksimal 5.000 karakter.</small>
        </div>

        <!-- ========== SATUSEHAT ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('SatuSehatCode') ?>">ID Clinical Impression</label>
            <input type="text" class="form-control ci-resume-satusehat-id" id="<?= $id('SatuSehatCode') ?>" name="SatuSehatCode" maxlength="255" value="<?= $value('SatuSehatCode') ?>" data-original="<?= $value('SatuSehatCode') ?>">
            <div class="form-check mt-2">
                <input class="form-check-input ci-resume-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat">
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasSatusehatId ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource ClinicalImpression</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted d-block">Jika dicentang, ID Clinical Impression dikosongkan dan diisi otomatis dari SATUSEHAT<?= $hasSatusehatId ? ' (ID yang sudah ada tetap dipakai untuk pembaruan)' : '' ?>. Jika tidak, data tidak dikirim dan ID dapat diisi manual.</small>
        </div>
    </div>
    <?php
}
