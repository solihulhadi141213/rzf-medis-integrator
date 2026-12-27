<?php
/**
 * FormFields.php
 * Field form imunisasi yang dipakai bersama oleh form tambah dan form edit. Field disusun vertikal.
 * Logika interaksi (Select2, kunjungan, info vaksin dan body site, checkbox SATUSEHAT) ditangani Imunisasi.js.
 */

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function imunisasiRenderFormFields(string $prefix, array $data = []): void
{
    $id = static function (string $field) use ($prefix): string {
        return imunisasiEscape($prefix . '_' . $field);
    };
    $isEdit = $prefix === 'edit';
    $hasImmunizationId = trim((string) ($data['id_immunization'] ?? '')) !== '';

    // ---------- Waktu pemberian pada zona waktu pengguna (tambah: default sekarang) ----------
    if ($isEdit) {
        [$givenDate, $givenTime] = imunisasiUtcToLocalParts($data['tanggal_pemberian'] ?? null);
    } else {
        $now = new DateTimeImmutable('now', imunisasiUserTimezone());
        [$givenDate, $givenTime] = [$now->format('Y-m-d'), $now->format('H:i')];
    }
    $currentStatus = (string) ($data['status_imunisasi'] ?? 'completed');
    $hasBodySite = trim((string) ($data['body_site_nama'] ?? '')) !== '' || trim((string) ($data['body_site_code'] ?? '')) !== '';
    ?>
    <div class="row g-3">
        <!-- ========== Pasien dan Kunjungan ========== -->
        <?php if ($isEdit): ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patient') ?>">Pasien</label>
                <input type="text" class="form-control" id="<?= $id('patient') ?>" value="<?= imunisasiEscape($data['noMedicalRecord'] . ' - ' . $data['patientName']) ?>" readonly>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounter') ?>">Kunjungan</label>
                <input type="text" class="form-control" id="<?= $id('encounter') ?>" value="<?= imunisasiEscape(imunisasiEncounterLabel($data['registrationDatetime'], $data['destination'])) ?>" readonly>
                <small class="form-text text-muted">Pasien dan kunjungan tidak dapat diubah karena berpengaruh pada data SATUSEHAT.</small>
            </div>
        <?php else: ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patientId') ?>">Pasien <span class="text-danger">*</span></label>
                <div class="imunisasi-select2">
                    <select class="form-select imunisasi-select-patient" id="<?= $id('patientId') ?>" name="patientId" required></select>
                </div>
                <small class="form-text text-muted">Cari berdasarkan nama, NIK, atau No.RM pasien.</small>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounterId') ?>">Kunjungan <span class="text-danger">*</span></label>
                <select class="form-select imunisasi-select-encounter" id="<?= $id('encounterId') ?>" name="encounterId" required disabled>
                    <option value="">Pilih pasien terlebih dahulu</option>
                </select>
                <small class="form-text text-muted">Daftar kunjungan mengikuti pasien yang dipilih.</small>
            </div>
        <?php endif; ?>

        <!-- ========== Jenis Vaksin ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('id_imunisasi_referensi') ?>">Jenis Vaksin <span class="text-danger">*</span></label>
            <div class="imunisasi-select2">
                <select class="form-select imunisasi-select-vaccine" id="<?= $id('id_imunisasi_referensi') ?>" name="id_imunisasi_referensi" required>
                    <?php if (!empty($data['referenceId'])): ?>
                        <option value="<?= (int) $data['referenceId'] ?>" selected><?= imunisasiEscape($data['vaccineName']) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($isEdit && empty($data['referenceId'])): ?>
                <small class="form-text text-danger">Referensi vaksin tersimpan (<?= imunisasiEscape($data['vaccineName']) ?>) tidak ditemukan. Pilih ulang jenis vaksin.</small>
            <?php endif; ?>
            <div class="imunisasi-vaccine-info mt-2"></div>
        </div>

        <!-- ========== Waktu Pemberian ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('tanggalPemberianDate') ?>">Tanggal &amp; Jam Pemberian <span class="text-danger">*</span></label>
            <div class="row g-2">
                <div class="col-7">
                    <input type="date" class="form-control" id="<?= $id('tanggalPemberianDate') ?>" name="tanggalPemberianDate" value="<?= imunisasiEscape($givenDate) ?>" required>
                </div>
                <div class="col-5">
                    <input type="time" class="form-control" id="<?= $id('tanggalPemberianTime') ?>" name="tanggalPemberianTime" value="<?= imunisasiEscape($givenTime) ?>" aria-label="Jam pemberian" required>
                </div>
            </div>
            <small class="form-text text-muted">Tidak boleh sebelum waktu pendaftaran kunjungan dan tidak boleh di masa depan.</small>
        </div>

        <!-- ========== Status ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('status_imunisasi') ?>">Status <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('status_imunisasi') ?>" name="status_imunisasi" required>
                <?php foreach (imunisasiStatuses($isEdit) as $value => $label): ?>
                    <option value="<?= imunisasiEscape($value) ?>"<?= $value === $currentStatus ? ' selected' : '' ?>><?= imunisasiEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- ========== Dosis, Batch, Kedaluwarsa, Produsen ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('dosis_ke') ?>">Dosis Ke</label>
            <input type="number" class="form-control" id="<?= $id('dosis_ke') ?>" name="dosis_ke" min="1" max="4294967295" step="1" value="<?= imunisasiEscape($data['dosis_ke'] ?? '') ?>" placeholder="Contoh: 1">
            <small class="form-text text-muted">Opsional. Bilangan bulat mulai 1.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('nomor_batch') ?>">Nomor Batch</label>
            <input type="text" class="form-control" id="<?= $id('nomor_batch') ?>" name="nomor_batch" maxlength="255" value="<?= imunisasiEscape($data['nomor_batch'] ?? '') ?>">
            <small class="form-text text-muted">Wajib untuk dikirim ke SATUSEHAT bila status Selesai.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('tanggal_kedaluwarsa') ?>">Tanggal Kedaluwarsa</label>
            <input type="date" class="form-control" id="<?= $id('tanggal_kedaluwarsa') ?>" name="tanggal_kedaluwarsa" value="<?= imunisasiEscape($data['tanggal_kedaluwarsa'] ?? '') ?>">
            <small class="form-text text-muted">Wajib untuk dikirim ke SATUSEHAT bila status Selesai.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('produsen_vaksin') ?>">Produsen Vaksin</label>
            <input type="text" class="form-control" id="<?= $id('produsen_vaksin') ?>" name="produsen_vaksin" maxlength="255" value="<?= imunisasiEscape($data['produsen_vaksin'] ?? '') ?>">
            <small class="form-text text-muted">Opsional, hanya disimpan lokal.</small>
        </div>

        <!-- ========== Body Site ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('id_body_site') ?>">Lokasi Tubuh (Body Site)</label>
            <div class="imunisasi-select2">
                <select class="form-select imunisasi-select-bodysite" id="<?= $id('id_body_site') ?>" name="id_body_site">
                    <?php if ($isEdit && $hasBodySite): ?>
                        <option value="keep" selected><?= imunisasiEscape(trim(($data['body_site_nama'] ?: '-') . ' (' . ($data['body_site_code'] ?: '-') . ')')) ?> - tersimpan</option>
                    <?php endif; ?>
                </select>
            </div>
            <small class="form-text text-muted">Opsional. Nilai body site disalin ke data imunisasi saat disimpan.</small>
            <div class="imunisasi-bodysite-info mt-2">
                <?php if ($isEdit && $hasBodySite): ?>
                    <div class="alert alert-success mb-0 small">
                        <div><b>Nama:</b> <?= imunisasiText($data['body_site_nama']) ?></div>
                        <div><b>Display:</b> <?= imunisasiText($data['body_site_display']) ?></div>
                        <div><b>Kode:</b> <?= imunisasiText($data['body_site_code']) ?></div>
                        <div><b>System:</b> <?= imunisasiText($data['body_site_system']) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ========== Tenaga Medis ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicalPersonelId') ?>">Tenaga Medis <span class="text-danger">*</span></label>
            <div class="imunisasi-select2">
                <select class="form-select imunisasi-select-personel" id="<?= $id('medicalPersonelId') ?>" name="medicalPersonelId" required>
                    <?php if (!empty($data['medicalPersonelId'])): ?>
                        <option value="<?= (int) $data['medicalPersonelId'] ?>" selected><?= imunisasiEscape($data['personelName'] . ($data['medicalPersonelCategory'] ? ' (' . $data['medicalPersonelCategory'] . ')' : '')) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($isEdit && empty($data['medicalPersonelId'])): ?>
                <small class="form-text text-danger">Tenaga medis tersimpan (<?= imunisasiEscape($data['MedicalPersonelName']) ?>) sudah dihapus. Pilih ulang tenaga medis.</small>
            <?php endif; ?>
        </div>

        <!-- ========== Catatan ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('catatan') ?>">Catatan</label>
            <textarea class="form-control" id="<?= $id('catatan') ?>" name="catatan" rows="3" maxlength="2000" placeholder="Catatan imunisasi (opsional)"><?= imunisasiEscape($data['catatan'] ?? '') ?></textarea>
        </div>

        <!-- ========== SATUSEHAT ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('id_immunization') ?>">ID Immunization</label>
            <input type="text" class="form-control imunisasi-immunization-id" id="<?= $id('id_immunization') ?>" name="id_immunization" maxlength="255" value="<?= imunisasiEscape($data['id_immunization'] ?? '') ?>" data-original="<?= imunisasiEscape($data['id_immunization'] ?? '') ?>">
            <div class="form-check mt-2">
                <input class="form-check-input imunisasi-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat">
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasImmunizationId ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource Immunization</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted d-block">Jika dicentang, ID Immunization dikosongkan dan diisi otomatis dari SATUSEHAT<?= $hasImmunizationId ? ' (ID yang sudah ada tetap dipakai untuk pembaruan)' : '' ?>. Jika tidak, data tidak dikirim dan ID Immunization dapat diisi manual.</small>
        </div>

        <!-- ========== Pilihan pengiriman SATUSEHAT (tampil bila checkbox kirim dicentang; tidak disimpan) ========== -->
        <div class="col-12 imunisasi-send-options d-none">
            <div class="border rounded p-3">
                <?php imunisasiRenderSendOptions($prefix); ?>
            </div>
        </div>
    </div>
    <?php
}
