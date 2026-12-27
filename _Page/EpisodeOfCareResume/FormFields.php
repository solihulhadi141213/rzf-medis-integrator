<?php
/**
 * FormFields.php
 * Field form episode of care yang dipakai bersama oleh form tambah dan form edit. Field disusun vertikal.
 * Logika interaksi (Select2, kunjungan, diagnosis, tanggal mulai, checkbox SATUSEHAT) ditangani EpisodeOfCareResume.js.
 */

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function eocResumeRenderFormFields(string $prefix, array $data = []): void
{
    $id = static function (string $field) use ($prefix): string {
        return eocResumeEscape($prefix . '_' . $field);
    };
    $isEdit = $prefix === 'edit';
    $hasEpisodeId = trim((string) ($data['satuSehatCode'] ?? '')) !== '';
    $currentStatus = (string) ($data['episodeOfCareStatus'] ?? 'active');
    $endAllowed    = in_array($currentStatus, eocResumeEndStatuses(), true);
    $today         = eocResumeToday();
    ?>
    <div class="row g-3">
        <!-- ========== Pasien dan Kunjungan Awal ========== -->
        <?php if ($isEdit): ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patient') ?>">Pasien</label>
                <input type="text" class="form-control" id="<?= $id('patient') ?>" value="<?= eocResumeEscape($data['noMedicalRecord'] . ' - ' . $data['patientName']) ?>" readonly>
                <div class="eoc-resume-history mt-2" data-patient-id="<?= (int) $data['patientId'] ?>"></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounter') ?>">Kunjungan Awal</label>
                <input type="text" class="form-control" id="<?= $id('encounter') ?>" value="<?= eocResumeEscape(eocResumeEncounterLabel($data['registrationDatetime'], $data['destination'])) ?>" readonly>
                <input type="hidden" class="eoc-resume-encounter-id" value="<?= (int) $data['encounterId'] ?>">
                <small class="form-text text-muted">Pasien dan kunjungan awal tidak dapat diubah karena berpengaruh pada data SATUSEHAT.</small>
            </div>
        <?php else: ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patientId') ?>">Pasien <span class="text-danger">*</span></label>
                <div class="eoc-resume-select2">
                    <select class="form-select eoc-resume-select-patient" id="<?= $id('patientId') ?>" name="patientId" required></select>
                </div>
                <small class="form-text text-muted">Cari berdasarkan nama, NIK, atau No.RM pasien.</small>
                <div class="eoc-resume-history mt-2" data-patient-id=""></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounterId') ?>">Kunjungan Awal <span class="text-danger">*</span></label>
                <select class="form-select eoc-resume-select-encounter eoc-resume-encounter-id" id="<?= $id('encounterId') ?>" name="encounterId" required disabled>
                    <option value="">Pilih pasien terlebih dahulu</option>
                </select>
                <small class="form-text text-muted">Kunjungan yang sudah terikat episode of care lain tidak dapat dipilih.</small>
            </div>
        <?php endif; ?>

        <!-- ========== Diagnosis (milik kunjungan awal) ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('diagnosisId') ?>">Diagnosis <span class="text-danger">*</span></label>
            <div class="eoc-resume-select2">
                <select class="form-select eoc-resume-select-diagnosis" id="<?= $id('diagnosisId') ?>" name="diagnosisId" required>
                    <?php if (!empty($data['diagnosisId'])): ?>
                        <option value="<?= (int) $data['diagnosisId'] ?>" selected><?= eocResumeEscape(eocResumeDiagnosisLabel($data)) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <small class="form-text text-muted">Hanya diagnosis dari kunjungan awal. Diagnosis tanpa ID Condition belum dapat dikirim ke SATUSEHAT.</small>
        </div>

        <!-- ========== Tenaga Medis ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicalPersonelId') ?>">Tenaga Medis <span class="text-danger">*</span></label>
            <div class="eoc-resume-select2">
                <select class="form-select eoc-resume-select-personel" id="<?= $id('medicalPersonelId') ?>" name="medicalPersonelId" required>
                    <?php if (!empty($data['medicalPersonelId'])): ?>
                        <option value="<?= (int) $data['medicalPersonelId'] ?>" selected><?= eocResumeEscape($data['personelName'] . ($data['medicalPersonelCategory'] ? ' (' . $data['medicalPersonelCategory'] . ')' : '')) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($isEdit && empty($data['medicalPersonelId'])): ?>
                <small class="form-text text-danger">Tenaga medis tersimpan (<?= eocResumeEscape($data['medicalPersonelName']) ?>) sudah dihapus. Pilih ulang tenaga medis.</small>
            <?php endif; ?>
        </div>

        <!-- ========== Referensi Episode Of Care ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('EpisodeOfCareReferenceId') ?>">Episode Of Care <span class="text-danger">*</span></label>
            <div class="eoc-resume-select2">
                <select class="form-select eoc-resume-select-reference" id="<?= $id('EpisodeOfCareReferenceId') ?>" name="EpisodeOfCareReferenceId" required>
                    <?php if (!empty($data['referenceId'])): ?>
                        <option value="<?= (int) $data['referenceId'] ?>" selected><?= eocResumeEscape($data['referenceName'] . ' (' . $data['episodeOfCareTypeCode'] . ')') ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($isEdit && empty($data['referenceId'])): ?>
                <small class="form-text text-danger">Referensi tersimpan (<?= eocResumeEscape($data['referenceName']) ?>) sudah dihapus. Pilih ulang referensi episode of care.</small>
            <?php endif; ?>
        </div>

        <!-- ========== Status ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('episodeOfCareStatus') ?>">Status <span class="text-danger">*</span></label>
            <select class="form-select eoc-resume-status" id="<?= $id('episodeOfCareStatus') ?>" name="episodeOfCareStatus" required>
                <?php foreach (eocResumeStatuses($isEdit) as $value => $label): ?>
                    <option value="<?= eocResumeEscape($value) ?>"<?= $value === $currentStatus ? ' selected' : '' ?>><?= eocResumeEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- ========== Tanggal Mulai dan Selesai ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('episodeOfCareStart') ?>">Tanggal Mulai <span class="text-danger">*</span></label>
            <input type="date" class="form-control eoc-resume-start" id="<?= $id('episodeOfCareStart') ?>" name="episodeOfCareStart" value="<?= eocResumeEscape($data['episodeOfCareStart'] ?? '') ?>" max="<?= eocResumeEscape($today) ?>" required>
            <small class="form-text text-muted">Bawaan: tanggal kunjungan awal. Tidak boleh sebelum tanggal kunjungan awal dan tidak boleh melewati hari ini.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('episodeOfCareEnd') ?>">Tanggal Selesai <span class="text-danger eoc-resume-end-required<?= $currentStatus === 'finished' ? '' : ' d-none' ?>">*</span></label>
            <input type="date" class="form-control eoc-resume-end" id="<?= $id('episodeOfCareEnd') ?>" name="episodeOfCareEnd" value="<?= eocResumeEscape($data['episodeOfCareEnd'] ?? '') ?>" max="<?= eocResumeEscape($today) ?>"<?= $currentStatus === 'finished' ? ' required' : '' ?><?= $endAllowed ? '' : ' disabled' ?>>
            <small class="form-text text-muted">Hanya dapat diisi bila status Selesai (finished, wajib) atau Dibatalkan (cancelled). Tidak boleh melewati hari ini.</small>
        </div>

        <!-- ========== SATUSEHAT ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('satuSehatCode') ?>">ID Episode Of Care</label>
            <input type="text" class="form-control eoc-resume-episode-id" id="<?= $id('satuSehatCode') ?>" name="satuSehatCode" maxlength="255" value="<?= eocResumeEscape($data['satuSehatCode'] ?? '') ?>" data-original="<?= eocResumeEscape($data['satuSehatCode'] ?? '') ?>">
            <div class="form-check mt-2">
                <input class="form-check-input eoc-resume-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat">
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasEpisodeId ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource EpisodeOfCare</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted d-block">Jika dicentang, ID Episode Of Care dikosongkan dan diisi otomatis dari SATUSEHAT<?= $hasEpisodeId ? ' (ID yang sudah ada tetap dipakai untuk pembaruan)' : '' ?>. Jika tidak, data tidak dikirim dan ID dapat diisi manual.</small>
        </div>
    </div>
    <?php
}
