<?php
/**
 * FormFields.php
 * Field form medication statement yang dipakai bersama oleh form tambah dan form edit. Field disusun vertikal.
 * Logika interaksi (Select2 pasien/nakes/KFA, kunjungan, alert informasi, kategori, checkbox SATUSEHAT)
 * ditangani MedicationStatementResume.js.
 */

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function medicationStatementResumeRenderFormFields(string $prefix, array $data = []): void
{
    $id = static function (string $field) use ($prefix): string {
        return medicationStatementResumeEscape($prefix . '_' . $field);
    };
    $value = static function (string $field) use ($data): string {
        return medicationStatementResumeEscape($data[$field] ?? '');
    };
    $isEdit = $prefix === 'edit';
    $hasSatusehatId = trim((string) ($data['SatuSehatCode'] ?? '')) !== '';
    $currentStatus = (string) ($data['status'] ?? medicationStatementResumeDefaultStatus());
    $currentCategory = (string) ($data['MedicationStatementCategoryCode'] ?? '');
    // Form tambah: System KFA terisi default; form edit memakai nilai tersimpan
    $kfaSystem = $isEdit ? (string) ($data['KfaObatSystem'] ?? '') : medicationStatementResumeKfaSystem();
    $kfaCode = (string) ($data['KfaObatCode'] ?? '');

    // Waktu pernyataan dalam zona waktu pengguna (tambah: waktu sekarang)
    $timezone = medicationStatementResumeUserTimezone();
    $asserted = $isEdit
        ? DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($data['dateAsserted'] ?? ''), new DateTimeZone('UTC'))
        : new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $assertedDate = $asserted ? $asserted->setTimezone($timezone)->format('Y-m-d') : '';
    $assertedTime = $asserted ? $asserted->setTimezone($timezone)->format('H:i') : '';
    ?>
    <div class="row g-3">
        <!-- ========== Pasien dan Kunjungan (readonly saat edit, K4) ========== -->
        <?php if ($isEdit): ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patient') ?>">Pasien</label>
                <input type="text" class="form-control" id="<?= $id('patient') ?>" value="<?= medicationStatementResumeEscape($data['noMedicalRecord'] . ' - ' . $data['patientName']) ?>" readonly>
                <div class="ms-resume-info mt-2" data-info="pasien" data-id="<?= (int) $data['patientId'] ?>"></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounter') ?>">Kunjungan</label>
                <input type="text" class="form-control" id="<?= $id('encounter') ?>" value="<?= medicationStatementResumeEscape($data['EncounterCode'] . ' - ' . medicationStatementResumeEncounterLabel($data['registrationDatetime'], $data['destination'])) ?>" readonly>
                <div class="ms-resume-info mt-2" data-info="kunjungan" data-id="<?= (int) $data['encounterId'] ?>"></div>
                <small class="form-text text-muted">Pasien dan kunjungan tidak dapat diubah.</small>
            </div>
        <?php else: ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patientId') ?>">Pasien <span class="text-danger">*</span></label>
                <div class="ms-resume-select2">
                    <select class="form-select ms-resume-select-patient" id="<?= $id('patientId') ?>" name="patientId" required></select>
                </div>
                <small class="form-text text-muted">Cari berdasarkan nama, NIK, atau No.RM pasien.</small>
                <div class="ms-resume-info mt-2" data-info="pasien" data-id=""></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounterId') ?>">Kunjungan <span class="text-danger">*</span></label>
                <select class="form-select ms-resume-select-encounter" id="<?= $id('encounterId') ?>" name="encounterId" required disabled>
                    <option value="">Pilih pasien terlebih dahulu</option>
                </select>
                <div class="ms-resume-info mt-2" data-info="kunjungan" data-id=""></div>
            </div>
        <?php endif; ?>

        <!-- ========== Tenaga Kesehatan ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicalPersonelId') ?>">Tenaga Kesehatan <span class="text-danger">*</span></label>
            <div class="ms-resume-select2">
                <select class="form-select ms-resume-select-personel" id="<?= $id('medicalPersonelId') ?>" name="medicalPersonelId" required>
                    <?php if (!empty($data['medicalPersonelId'])): ?>
                        <option value="<?= (int) $data['medicalPersonelId'] ?>" selected><?= medicationStatementResumeEscape($data['personelName'] . (!empty($data['medicalPersonelCategory']) ? ' (' . $data['medicalPersonelCategory'] . ')' : '')) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($isEdit && empty($data['medicalPersonelId'])): ?>
                <small class="form-text text-danger d-block">Tenaga kesehatan tersimpan (<?= medicationStatementResumeEscape($data['medicalPersonelName']) ?>) sudah tidak ada. Pilih ulang.</small>
            <?php endif; ?>
            <small class="form-text text-muted">Tenaga kesehatan yang sudah dihapus tidak ditampilkan.</small>
            <div class="ms-resume-info mt-2" data-info="nakes" data-id="<?= (int) ($data['medicalPersonelId'] ?? 0) ?: '' ?>"></div>
        </div>

        <!-- ========== Obat KFA (opsional saat simpan, wajib saat kirim, K5) ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('kfa_search') ?>">Cari Obat KFA</label>
            <div class="ms-resume-select2">
                <select class="form-select ms-resume-select-kfa" id="<?= $id('kfa_search') ?>">
                    <?php if ($kfaCode !== ''): ?>
                        <option value="<?= medicationStatementResumeEscape($kfaCode) ?>" selected><?= medicationStatementResumeEscape($kfaCode . ' - ' . ($data['KfaObatDisplay'] ?? '')) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <small class="form-text text-muted">Pencarian produk farmasi KFA dari SATUSEHAT (minimal 3 huruf). Memilih obat mengisi Kode, Display, dan System KFA di bawah; isian tetap dapat diubah atau diketik sendiri.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('KfaObatCode') ?>">Kode KFA</label>
            <input type="text" class="form-control ms-resume-kfa-code" id="<?= $id('KfaObatCode') ?>" name="KfaObatCode" maxlength="50" inputmode="numeric" pattern="[0-9]*" value="<?= $value('KfaObatCode') ?>" placeholder="Contoh: 93002512">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('KfaObatDisplay') ?>">Display KFA</label>
            <input type="text" class="form-control ms-resume-kfa-display" id="<?= $id('KfaObatDisplay') ?>" name="KfaObatDisplay" maxlength="255" value="<?= $value('KfaObatDisplay') ?>" placeholder="Nama obat sesuai KFA">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('KfaObatSystem') ?>">System KFA</label>
            <input type="url" class="form-control ms-resume-kfa-system" id="<?= $id('KfaObatSystem') ?>" name="KfaObatSystem" maxlength="255" value="<?= medicationStatementResumeEscape($kfaSystem) ?>" placeholder="<?= medicationStatementResumeEscape(medicationStatementResumeKfaSystem()) ?>">
            <small class="form-text text-muted">Obat KFA boleh dikosongkan bila belum diketahui atau tidak ditemukan di KFA, tetapi data belum dapat dikirim ke SATUSEHAT sebelum Kode, Display, dan System KFA dilengkapi.</small>
        </div>

        <!-- ========== Kategori (daftar tetap, K6) ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('MedicationStatementCategoryCode') ?>">Kategori Medication Statement <span class="text-danger">*</span></label>
            <select class="form-select ms-resume-select-category" id="<?= $id('MedicationStatementCategoryCode') ?>" name="MedicationStatementCategoryCode" required>
                <option value="">Pilih Kategori</option>
                <?php foreach (medicationStatementResumeCategories() as $code => [$name, $display]): ?>
                    <option value="<?= medicationStatementResumeEscape($code) ?>"
                        data-name="<?= medicationStatementResumeEscape($name) ?>"
                        data-display="<?= medicationStatementResumeEscape($display) ?>"
                        data-system="<?= medicationStatementResumeEscape(medicationStatementResumeCategorySystem()) ?>"<?= $code === $currentCategory ? ' selected' : '' ?>><?= medicationStatementResumeEscape($name . ' (' . $display . ')') ?></option>
                <?php endforeach; ?>
            </select>
            <div class="ms-resume-category-info mt-2"></div>
        </div>

        <!-- ========== Periode Konsumsi (opsional, K7) ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('effectivePeriodStart') ?>">Tanggal Mulai</label>
            <input type="date" class="form-control" id="<?= $id('effectivePeriodStart') ?>" name="effectivePeriodStart" min="<?= medicationStatementResumeEscape(medicationStatementResumeMinimumDate()) ?>" value="<?= $value('effectivePeriodStart') ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('effectivePeriodEnd') ?>">Tanggal Selesai</label>
            <input type="date" class="form-control" id="<?= $id('effectivePeriodEnd') ?>" name="effectivePeriodEnd" min="<?= medicationStatementResumeEscape(medicationStatementResumeMinimumDate()) ?>" value="<?= $value('effectivePeriodEnd') ?>">
            <small class="form-text text-muted">Opsional. Tanggal selesai hanya dapat diisi bila tanggal mulai diisi, dan tidak boleh lebih awal dari tanggal mulai. Tanggal di masa depan boleh disimpan, tetapi baru dapat dikirim ke SATUSEHAT setelah tanggal tersebut lewat.</small>
        </div>

        <!-- ========== Waktu Pernyataan (K11) ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('asserted_date') ?>">Tanggal Pernyataan <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="<?= $id('asserted_date') ?>" name="asserted_date" required value="<?= medicationStatementResumeEscape($assertedDate) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('asserted_time') ?>">Jam Pernyataan <span class="text-danger">*</span></label>
            <input type="time" class="form-control" id="<?= $id('asserted_time') ?>" name="asserted_time" required value="<?= medicationStatementResumeEscape($assertedTime) ?>">
            <small class="form-text text-muted">Waktu pasien menyatakan riwayat penggunaan obat ini. Zona waktu <?= medicationStatementResumeEscape($timezone->getName()) ?>; tidak boleh di masa depan.</small>
        </div>

        <!-- ========== Dosis dan Keterangan ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('dosis') ?>">Dosis <span class="text-danger">*</span></label>
            <textarea class="form-control" id="<?= $id('dosis') ?>" name="dosis" rows="2" maxlength="1000" required placeholder="Contoh: 1 tablet, 3 kali sehari sesudah makan"><?= $value('dosis') ?></textarea>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('Keterangan') ?>">Keterangan</label>
            <textarea class="form-control" id="<?= $id('Keterangan') ?>" name="Keterangan" rows="3" maxlength="5000" placeholder="Keterangan penggunaan obat (opsional)"><?= $value('Keterangan') ?></textarea>
        </div>

        <!-- ========== Status ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('status') ?>">Status <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('status') ?>" name="status" required>
                <?php foreach (medicationStatementResumeStatuses($isEdit) as $option => $label): ?>
                    <option value="<?= medicationStatementResumeEscape($option) ?>"<?= $option === $currentStatus ? ' selected' : '' ?>><?= medicationStatementResumeEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- ========== SATUSEHAT ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('SatuSehatCode') ?>">ID Medication Statement</label>
            <input type="text" class="form-control ms-resume-satusehat-id" id="<?= $id('SatuSehatCode') ?>" name="SatuSehatCode" maxlength="255" value="<?= $value('SatuSehatCode') ?>" data-original="<?= $value('SatuSehatCode') ?>">
            <div class="form-check mt-2">
                <input class="form-check-input ms-resume-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat">
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasSatusehatId ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource MedicationStatement</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted d-block">Jika dicentang, ID Medication Statement dikosongkan dan diisi otomatis dari SATUSEHAT<?= $hasSatusehatId ? ' (ID yang sudah ada tetap dipakai untuk pembaruan)' : '' ?>. Jika tidak, data tidak dikirim dan ID dapat diisi manual.</small>
        </div>
    </div>
    <?php
}
