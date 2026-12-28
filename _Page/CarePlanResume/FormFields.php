<?php
/**
 * FormFields.php
 * Field form rencana perawatan yang dipakai bersama oleh form tambah dan form edit. Field disusun vertikal.
 * Logika interaksi (Select2, kunjungan, alert informasi, isi kategori dari referensi, checkbox SATUSEHAT)
 * ditangani CarePlanResume.js.
 */

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function carePlanResumeRenderFormFields(string $prefix, array $data = []): void
{
    $id = static function (string $field) use ($prefix): string {
        return carePlanResumeEscape($prefix . '_' . $field);
    };
    $value = static function (string $field) use ($data): string {
        return carePlanResumeEscape($data[$field] ?? '');
    };
    $isEdit = $prefix === 'edit';
    $hasCarePlanId = trim((string) ($data['SatuSehatCode'] ?? '')) !== '';
    $currentIntent = (string) ($data['CarePlanIntent'] ?? 'plan');
    $currentStatus = (string) ($data['CarePlanStatus'] ?? 'active');
    // Form tambah: System kategori terisi SNOMED CT; form edit memakai nilai tersimpan
    $system = $isEdit ? (string) ($data['CarePlanCategorySystem'] ?? '') : 'http://snomed.info/sct';
    ?>
    <div class="row g-3">
        <!-- ========== Pasien dan Kunjungan ========== -->
        <?php if ($isEdit): ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patient') ?>">Pasien</label>
                <input type="text" class="form-control" id="<?= $id('patient') ?>" value="<?= carePlanResumeEscape($data['noMedicalRecord'] . ' - ' . $data['patientName']) ?>" readonly>
                <div class="care-plan-resume-info mt-2" data-info="pasien" data-id="<?= (int) $data['patientId'] ?>"></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounter') ?>">Kunjungan</label>
                <input type="text" class="form-control" id="<?= $id('encounter') ?>" value="<?= carePlanResumeEscape(carePlanResumeEncounterLabel($data['registrationDatetime'], $data['destination'])) ?>" readonly>
                <div class="care-plan-resume-info mt-2" data-info="kunjungan" data-id="<?= (int) $data['encounterId'] ?>"></div>
                <small class="form-text text-muted">Pasien dan kunjungan tidak dapat diubah karena berpengaruh pada data SATUSEHAT.</small>
            </div>
        <?php else: ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patientId') ?>">Pasien <span class="text-danger">*</span></label>
                <div class="care-plan-resume-select2">
                    <select class="form-select care-plan-resume-select-patient" id="<?= $id('patientId') ?>" name="patientId" required></select>
                </div>
                <small class="form-text text-muted">Cari berdasarkan nama, NIK, atau No.RM pasien.</small>
                <div class="care-plan-resume-info mt-2" data-info="pasien" data-id=""></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounterId') ?>">Kunjungan <span class="text-danger">*</span></label>
                <select class="form-select care-plan-resume-select-encounter" id="<?= $id('encounterId') ?>" name="encounterId" required disabled>
                    <option value="">Pilih pasien terlebih dahulu</option>
                </select>
                <div class="care-plan-resume-info mt-2" data-info="kunjungan" data-id=""></div>
            </div>
        <?php endif; ?>

        <!-- ========== Tenaga Kesehatan ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicalPersonelId') ?>">Tenaga Kesehatan <span class="text-danger">*</span></label>
            <div class="care-plan-resume-select2">
                <select class="form-select care-plan-resume-select-personel" id="<?= $id('medicalPersonelId') ?>" name="medicalPersonelId" required>
                    <?php if (!empty($data['medicalPersonelId'])): ?>
                        <option value="<?= (int) $data['medicalPersonelId'] ?>" selected><?= carePlanResumeEscape($data['personelName'] . ($data['medicalPersonelCategory'] ? ' (' . $data['medicalPersonelCategory'] . ')' : '')) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <small class="form-text text-muted">Tenaga kesehatan yang sudah dihapus tidak ditampilkan.</small>
            <div class="care-plan-resume-info mt-2" data-info="nakes" data-id="<?= (int) ($data['medicalPersonelId'] ?? 0) ?: '' ?>"></div>
        </div>

        <!-- ========== Judul ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('CarePlanTitle') ?>">Judul Rencana Perawatan <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="<?= $id('CarePlanTitle') ?>" name="CarePlanTitle" maxlength="255" required value="<?= $value('CarePlanTitle') ?>" placeholder="Contoh: Rencana pemulangan pasien">
        </div>

        <!-- ========== Referensi dan Kategori (opsional, K4; tetap dapat diubah, K5) ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('CarePlanReferenceId') ?>">Referensi Rencana Perawatan</label>
            <div class="care-plan-resume-select2">
                <select class="form-select care-plan-resume-select-reference" id="<?= $id('CarePlanReferenceId') ?>" name="CarePlanReferenceId">
                    <?php if (!empty($data['referenceId'])): ?>
                        <option value="<?= (int) $data['referenceId'] ?>" selected><?= carePlanResumeEscape($data['referenceName'] . ' (' . $data['CarePlanCategoryCode'] . ')') ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($isEdit && !empty($data['CarePlanCategoryName']) && empty($data['referenceId'])): ?>
                <small class="form-text text-danger d-block">Referensi tersimpan (<?= carePlanResumeEscape($data['CarePlanCategoryName']) ?>) sudah dihapus. Pilih ulang bila perlu.</small>
            <?php endif; ?>
            <small class="form-text text-muted">Opsional. Memilih referensi mengisi Display, Code, dan System di bawah. Kategori wajib lengkap sebelum dikirim ke SATUSEHAT.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('CarePlanCategoryDisplay') ?>">Display Referensi</label>
            <input type="text" class="form-control care-plan-resume-category-display" id="<?= $id('CarePlanCategoryDisplay') ?>" name="CarePlanCategoryDisplay" maxlength="266" value="<?= $value('CarePlanCategoryDisplay') ?>" placeholder="Contoh: Discharge care plan">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('CarePlanCategoryCode') ?>">Code Referensi</label>
            <input type="text" class="form-control care-plan-resume-category-code" id="<?= $id('CarePlanCategoryCode') ?>" name="CarePlanCategoryCode" maxlength="20" pattern="[A-Za-z0-9.\-]+" value="<?= $value('CarePlanCategoryCode') ?>" placeholder="Contoh: 736372004">
            <small class="form-text text-muted">Maksimal 20 karakter: huruf, angka, titik, dan tanda hubung.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('CarePlanCategorySystem') ?>">System Referensi</label>
            <div class="position-relative">
                <input type="url" class="form-control care-plan-resume-category-system care-plan-resume-system" id="<?= $id('CarePlanCategorySystem') ?>" name="CarePlanCategorySystem" maxlength="2000" value="<?= carePlanResumeEscape($system) ?>" placeholder="http://snomed.info/sct">
                <!-- Pilihan cepat URL system, tampil saat isian diklik 2x -->
                <div class="list-group care-plan-resume-system-suggest d-none" role="listbox" aria-label="Pilihan system">
                    <?php foreach (carePlanResumeSystemOptions() as $label => $url): ?>
                        <button type="button" class="list-group-item list-group-item-action" data-system="<?= carePlanResumeEscape($url) ?>" role="option">
                            <span class="d-block fw-semibold"><?= carePlanResumeEscape($label) ?></span><small class="text-muted"><?= carePlanResumeEscape($url) ?></small>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <small class="form-text text-muted">Klik 2x untuk memilih URL system, atau ketik manual.</small>
        </div>

        <!-- ========== Tujuan dan Status ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('CarePlanIntent') ?>">Tujuan <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('CarePlanIntent') ?>" name="CarePlanIntent" required>
                <?php foreach (carePlanResumeIntents() as $option => $label): ?>
                    <option value="<?= carePlanResumeEscape($option) ?>"<?= $option === $currentIntent ? ' selected' : '' ?>><?= carePlanResumeEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('CarePlanStatus') ?>">Status <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('CarePlanStatus') ?>" name="CarePlanStatus" required>
                <?php foreach (carePlanResumeStatuses($isEdit) as $option => $label): ?>
                    <option value="<?= carePlanResumeEscape($option) ?>"<?= $option === $currentStatus ? ' selected' : '' ?>><?= carePlanResumeEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- ========== Deskripsi ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('CarePlanDescription') ?>">Deskripsi Rencana Perawatan</label>
            <textarea class="form-control" id="<?= $id('CarePlanDescription') ?>" name="CarePlanDescription" rows="4" maxlength="5000" placeholder="Uraian ruang lingkup rencana perawatan"><?= $value('CarePlanDescription') ?></textarea>
            <small class="form-text text-muted">Opsional, maksimal 5.000 karakter.</small>
        </div>

        <!-- ========== SATUSEHAT ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('SatuSehatCode') ?>">ID Care Plan</label>
            <input type="text" class="form-control care-plan-resume-satusehat-id" id="<?= $id('SatuSehatCode') ?>" name="SatuSehatCode" maxlength="255" value="<?= $value('SatuSehatCode') ?>" data-original="<?= $value('SatuSehatCode') ?>">
            <div class="form-check mt-2">
                <input class="form-check-input care-plan-resume-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat">
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasCarePlanId ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource CarePlan</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted d-block">Jika dicentang, ID Care Plan dikosongkan dan diisi otomatis dari SATUSEHAT<?= $hasCarePlanId ? ' (ID yang sudah ada tetap dipakai untuk pembaruan)' : '' ?>. Jika tidak, data tidak dikirim dan ID dapat diisi manual.</small>
        </div>
    </div>
    <?php
}
