<?php
/**
 * FormFields.php
 * Field form tindakan yang dipakai bersama oleh form tambah dan form edit. Field disusun vertikal.
 * Logika interaksi (Select2, kunjungan, info referensi, baris performer, checkbox SATUSEHAT) ditangani ProcedureResume.js.
 */

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function procedureResumeRenderFormFields(string $prefix, array $data = []): void
{
    $id = static function (string $field) use ($prefix): string {
        return procedureResumeEscape($prefix . '_' . $field);
    };
    $isEdit = $prefix === 'edit';
    $hasProcedureCode = trim((string) ($data['satusehatCode'] ?? '')) !== '';

    // ---------- Waktu mulai/selesai pada zona waktu pengguna (tambah: default sekarang) ----------
    if ($isEdit) {
        [$startDate, $startTime] = procedureResumeUtcToLocalParts($data['procedureStart'] ?? null);
        [$endDate, $endTime] = procedureResumeUtcToLocalParts($data['procedureEnd'] ?? null);
    } else {
        $now = new DateTimeImmutable('now', procedureResumeUserTimezone());
        [$startDate, $startTime] = [$now->format('Y-m-d'), $now->format('H:i')];
        [$endDate, $endTime] = ['', ''];
    }
    $currentVersion = (string) ($data['resonReference'] ?? 'ICD10');
    $hasReason = trim((string) ($data['resonCode'] ?? '')) !== '';
    $reasonFound = $hasReason && !empty($data['resonIcdId']);
    ?>
    <div class="row g-3">
        <!-- ========== Pasien dan Kunjungan ========== -->
        <?php if ($isEdit): ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patient') ?>">Pasien</label>
                <input type="text" class="form-control" id="<?= $id('patient') ?>" value="<?= procedureResumeEscape($data['noMedicalRecord'] . ' - ' . $data['patientName']) ?>" readonly>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounter') ?>">Kunjungan</label>
                <input type="text" class="form-control" id="<?= $id('encounter') ?>" value="<?= procedureResumeEscape(procedureResumeEncounterLabel($data['registrationDatetime'], $data['destination'])) ?>" readonly>
                <small class="form-text text-muted">Pasien dan kunjungan tidak dapat diubah karena berpengaruh pada data SATUSEHAT.</small>
            </div>
        <?php else: ?>
            <div class="col-12">
                <input type="hidden" name="patientId" class="procedure-resume-patient-id" value="">
                <label class="form-label" for="<?= $id('noMedicalRecord') ?>">Pasien <span class="text-danger">*</span></label>
                <select class="form-select procedure-resume-select-patient" id="<?= $id('noMedicalRecord') ?>" name="noMedicalRecord" required></select>
                <small class="form-text text-muted">Cari berdasarkan nama, NIK, atau No.RM pasien.</small>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounterId') ?>">Kunjungan <span class="text-danger">*</span></label>
                <select class="form-select procedure-resume-select-encounter" id="<?= $id('encounterId') ?>" name="encounterId" required disabled>
                    <option value="">Pilih pasien terlebih dahulu</option>
                </select>
                <small class="form-text text-muted">Daftar kunjungan mengikuti pasien yang dipilih.</small>
            </div>
        <?php endif; ?>

        <!-- ========== Waktu Pelaksanaan ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('procedureStartDate') ?>">Tanggal &amp; Jam Mulai <span class="text-danger">*</span></label>
            <div class="row g-2">
                <div class="col-7">
                    <input type="date" class="form-control" id="<?= $id('procedureStartDate') ?>" name="procedureStartDate" value="<?= procedureResumeEscape($startDate) ?>" required>
                </div>
                <div class="col-5">
                    <input type="time" class="form-control" id="<?= $id('procedureStartTime') ?>" name="procedureStartTime" value="<?= procedureResumeEscape($startTime) ?>" aria-label="Jam mulai" required>
                </div>
            </div>
            <small class="form-text text-muted">Tidak boleh sebelum waktu pendaftaran kunjungan.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('procedureEndDate') ?>">Tanggal &amp; Jam Selesai</label>
            <div class="row g-2">
                <div class="col-7">
                    <input type="date" class="form-control" id="<?= $id('procedureEndDate') ?>" name="procedureEndDate" value="<?= procedureResumeEscape($endDate) ?>">
                </div>
                <div class="col-5">
                    <input type="time" class="form-control" id="<?= $id('procedureEndTime') ?>" name="procedureEndTime" value="<?= procedureResumeEscape($endTime) ?>" aria-label="Jam selesai">
                </div>
            </div>
            <small class="form-text text-muted">Kosongkan bila tindakan masih rencana.</small>
        </div>

        <!-- ========== Referensi Tindakan ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('procedureReferenceId') ?>">Referensi Tindakan <span class="text-danger">*</span></label>
            <select class="form-select procedure-resume-select-reference" id="<?= $id('procedureReferenceId') ?>" name="procedureReferenceId" required>
                <?php if (!empty($data['procedureReferenceId'])): ?>
                    <option value="<?= (int) $data['procedureReferenceId'] ?>" selected><?= procedureResumeEscape($data['procedureName'] . ' (' . ($data['procedureCategoryName'] ?: '-') . ')') ?></option>
                <?php endif; ?>
            </select>
            <div class="procedure-resume-reference-info mt-2"></div>
        </div>

        <!-- ========== Alasan Tindakan ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('resonReference') ?>">Versi Kode Alasan <span class="text-danger">*</span></label>
            <select class="form-select procedure-resume-select-version" id="<?= $id('resonReference') ?>" name="resonReference" required>
                <?php foreach (procedureResumeReasonVersions() as $version): ?>
                    <option value="<?= procedureResumeEscape($version) ?>"<?= $version === $currentVersion ? ' selected' : '' ?>><?= procedureResumeEscape($version) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Saat ini SATUSEHAT Procedure hanya menerima kode alasan ICD10.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('resonIcdId') ?>">Kode Alasan</label>
            <select class="form-select procedure-resume-select-reason" id="<?= $id('resonIcdId') ?>" name="resonIcdId">
                <?php if ($reasonFound): ?>
                    <option value="<?= (int) $data['resonIcdId'] ?>" selected><?= procedureResumeEscape($data['resonCode'] . ' - ' . $data['resonDisplay']) ?></option>
                <?php endif; ?>
            </select>
            <?php if ($hasReason && !$reasonFound): ?>
                <small class="form-text text-danger">Kode tersimpan (<?= procedureResumeEscape($data['resonCode']) ?>) sudah tidak ada di referensi ICD. Pilih ulang kode alasan; bila dibiarkan kosong, kode alasan akan dihapus saat disimpan.</small>
            <?php else: ?>
                <small class="form-text text-muted">Opsional. Cari kode atau deskripsi ICD sesuai versi yang dipilih.</small>
            <?php endif; ?>
        </div>

        <?php if (!$isEdit): ?>
            <!-- ========== Performer (baris dinamis, boleh kosong) ========== -->
            <div class="col-12">
                <label class="form-label d-block">Performer (Nakes yang Terlibat)</label>
                <div class="procedure-resume-performer-list"></div>
                <button type="button" class="btn btn-sm btn-outline-primary procedure-resume-add-performer">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Performer
                </button>
                <small class="form-text text-muted d-block">Boleh dikosongkan. Untuk dikirim ke SATUSEHAT, minimal satu performer harus memiliki ID Practitioner.</small>
            </div>
        <?php else: ?>
            <div class="col-12">
                <small class="text-muted"><i class="bi bi-info-circle" aria-hidden="true"></i> Performer dikelola melalui menu <b>Performer</b> pada kolom Opsi.</small>
            </div>
        <?php endif; ?>

        <!-- ========== Kondisi Setelah Tindakan ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('postProcedure') ?>">Kondisi Setelah Tindakan</label>
            <textarea class="form-control" id="<?= $id('postProcedure') ?>" name="postProcedure" rows="3" maxlength="2000" placeholder="Keterangan kondisi pasien setelah tindakan (opsional)"><?= procedureResumeEscape($data['postProcedure'] ?? '') ?></textarea>
        </div>

        <!-- ========== SATUSEHAT ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('satusehatCode') ?>">ID Procedure</label>
            <input type="text" class="form-control procedure-resume-procedure-id" id="<?= $id('satusehatCode') ?>" name="satusehatCode" maxlength="50" value="<?= procedureResumeEscape($data['satusehatCode'] ?? '') ?>" data-original="<?= procedureResumeEscape($data['satusehatCode'] ?? '') ?>">
            <div class="form-check mt-2">
                <input class="form-check-input procedure-resume-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat">
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasProcedureCode ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource Procedure</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted">Jika dicentang, ID Procedure dikosongkan dan diisi otomatis dari SATUSEHAT<?= $hasProcedureCode ? ' (ID yang sudah ada tetap dipakai untuk pembaruan)' : '' ?>. Jika tidak, data tidak dikirim dan ID Procedure dapat diisi manual.</small>
        </div>
    </div>
    <?php if (!$isEdit): ?>
        <!-- Template satu baris performer (disalin oleh ProcedureResume.js) -->
        <template class="procedure-resume-performer-template">
            <div class="border rounded p-2 mb-2 procedure-resume-performer-row">
                <div class="row g-2">
                    <div class="col-12 col-md-5">
                        <select class="form-select" name="performerType[]" aria-label="Tipe performer" required>
                            <option value="">Pilih Tipe</option>
                            <?php foreach (procedureResumePerformerTypes() as $value => $label): ?>
                                <option value="<?= procedureResumeEscape($value) ?>"><?= procedureResumeEscape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-10 col-md-6">
                        <select class="form-select procedure-resume-select-personel" name="performerPersonelId[]" aria-label="Nakes" required></select>
                    </div>
                    <div class="col-2 col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger procedure-resume-remove-performer" title="Hapus baris" aria-label="Hapus baris">
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-12">
                        <textarea class="form-control" name="performerNote[]" rows="2" maxlength="2000" placeholder="Catatan performer (opsional)" aria-label="Catatan performer"></textarea>
                    </div>
                </div>
            </div>
        </template>
    <?php endif; ?>
    <?php
}
