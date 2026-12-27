<?php
/**
 * FormKunjungan.php
 * Template field form kunjungan yang dipakai bersama oleh form tambah (ModalKunjungan.php) dan form edit (FormEdit.php).
 *
 * Variabel yang harus disiapkan sebelum include:
 * - $formData            : array record kunjungan dari encounterGetRecord() (kosong untuk tambah)
 * - $formSuffix          : akhiran id elemen ('' untuk tambah, '_edit' untuk edit)
 * - $formCanCreatePatient: bool menampilkan tombol tambah pasien
 */

$formData = $formData ?? [];
$formSuffix = $formSuffix ?? '';
$formCanCreatePatient = $formCanCreatePatient ?? false;
$isEditForm = !empty($formData['encounterId']);
$fieldValue = static function (string $key, string $default = '') use ($formData): string {
    return (string)($formData[$key] ?? $default);
};

// Tanggal dan jam kunjungan dalam zona waktu pengguna (form edit)
$registrationDate = '';
$registrationTime = '';
if ($isEditForm && !empty($formData['registrationDatetime'])) {
    $registrationDate = patientFormatDateTime($formData['registrationDatetime'], 'Y-m-d');
    $registrationTime = patientFormatDateTime($formData['registrationDatetime'], 'H:i');
}

// Poliklinik aktif, ditambah poliklinik yang sudah tersimpan (form edit)
$polyclinicStmt = $GLOBALS['Conn']->prepare(
    'SELECT polyclinicId, polyclinicCode, polyclinicName FROM polyclinic
     WHERE polyclinicStatus = 1 OR polyclinicId = :selected
     ORDER BY polyclinicName ASC'
);
$polyclinicStmt->execute([':selected' => (int)($formData['polyclinicId'] ?? 0)]);
$polyclinics = $polyclinicStmt->fetchAll(PDO::FETCH_ASSOC);

$selectedStatus = $fieldValue('status', 'arrived');
$selectedPriority = $fieldValue('priority', 'R');
$selectedDestination = $fieldValue('destination', 'AMB');
$hasAssurance = (int)($formData['assurance'] ?? 0) === 1;
?>
<!-- ---------- Pasien ---------- -->
<div class="mb-3">
    <label for="patientId<?= $formSuffix ?>" class="form-label">No.RM <span class="text-danger">*</span></label>
    <div class="input-group flex-nowrap">
        <div class="flex-grow-1 encounter-select2-wrap">
            <select name="patientId" id="patientId<?= $formSuffix ?>" class="form-select encounter-select2-patient" required>
                <?php if ($isEditForm): ?>
                    <option value="<?= (int)$formData['patientId'] ?>" selected
                        data-rm="<?= patientEscape($formData['noMedicalRecord']) ?>"
                        data-name="<?= patientEscape($formData['patientName']) ?>"
                        data-nik="<?= patientEscape(patientMaskNik($formData['nik'])) ?>"
                        data-category="<?= patientEscape(patientCategoryLabel($formData['isInfant'])) ?>">
                        <?= patientEscape($formData['noMedicalRecord'] . ' - ' . $formData['patientName']) ?>
                    </option>
                <?php endif; ?>
            </select>
        </div>
        <?php if ($formCanCreatePatient): ?>
            <button type="button" class="btn btn-outline-primary encounter-add-patient" title="Tambah pasien baru">
                <i class="bi bi-person-plus" aria-hidden="true"></i> Pasien
            </button>
        <?php endif; ?>
    </div>
    <small class="form-text text-muted">Cari berdasarkan No.RM, nama, atau NIK.</small>
    <?php if (!empty($formData['episodeOfCareId'])): ?>
        <small class="form-text text-muted d-block">Pasien tidak dapat diganti selama kunjungan terikat Episode Of Care.</small>
    <?php endif; ?>
    <div class="encounter-patient-info mt-2"></div>
</div>

<!-- ---------- Episode Of Care (opsional) ---------- -->
<div class="mb-3">
    <label for="episodeOfCareId<?= $formSuffix ?>" class="form-label">Episode Of Care</label>
    <?php if (!empty($formData['isEpisodeOfCareBase'])): ?>
        <!-- Kunjungan awal EOC: pilihan dikunci, nilai tetap dikirim lewat input tersembunyi -->
        <input type="hidden" name="episodeOfCareId" value="<?= (int)$formData['episodeOfCareId'] ?>">
        <input type="text" id="episodeOfCareId<?= $formSuffix ?>" class="form-control" value="<?= patientEscape(encounterEpisodeOfCareLabel($formData)) ?>" readonly>
        <small class="form-text text-muted">Kunjungan ini adalah kunjungan awal Episode Of Care sehingga tidak dapat dilepas atau diganti.</small>
    <?php else: ?>
        <div class="encounter-select2-wrap">
            <select name="episodeOfCareId" id="episodeOfCareId<?= $formSuffix ?>" class="form-select encounter-select2-eoc" data-selected="<?= (int)($formData['episodeOfCareId'] ?? 0) ?>">
                <?php if (!empty($formData['episodeOfCareId'])): ?>
                    <option value="<?= (int)$formData['episodeOfCareId'] ?>" selected><?= patientEscape(encounterEpisodeOfCareLabel($formData)) ?></option>
                <?php endif; ?>
            </select>
        </div>
        <small class="form-text text-muted">Opsional. Hanya bila kunjungan bagian dari episode perawatan pasien ini; tanggal kunjungan harus dalam periode Episode Of Care.</small>
    <?php endif; ?>
</div>

<!-- ---------- Kunjungan ---------- -->
<div class="mb-3">
    <label for="EncounterCode<?= $formSuffix ?>" class="form-label">Kode Kunjungan <span class="text-danger">*</span></label>
    <div class="input-group">
        <input type="text" name="EncounterCode" id="EncounterCode<?= $formSuffix ?>" class="form-control" maxlength="20" required value="<?= patientEscape($fieldValue('EncounterCode')) ?>">
        <button type="button" class="btn btn-outline-primary encounter-generate-code" title="Buat kode kunjungan 20 digit">
            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Generate
        </button>
    </div>
</div>
<div class="mb-3">
    <label for="registrationDate<?= $formSuffix ?>" class="form-label">Tanggal Kunjungan <span class="text-danger">*</span></label>
    <input type="date" name="registrationDate" id="registrationDate<?= $formSuffix ?>" class="form-control encounter-date" required value="<?= patientEscape($registrationDate) ?>">
</div>
<div class="mb-3">
    <label for="registrationTime<?= $formSuffix ?>" class="form-label">Jam Kunjungan <span class="text-danger">*</span></label>
    <input type="time" name="registrationTime" id="registrationTime<?= $formSuffix ?>" class="form-control encounter-time" required value="<?= patientEscape($registrationTime) ?>">
    <small class="form-text text-muted">Zona waktu: <?= patientEscape(encounterUserTimezone()->getName()) ?></small>
</div>
<div class="mb-3">
    <label for="reasonForVisit<?= $formSuffix ?>" class="form-label">Alasan Kunjungan</label>
    <input type="text" name="reasonForVisit" id="reasonForVisit<?= $formSuffix ?>" class="form-control" maxlength="100" placeholder="Berobat, Kontrol, MCU, Imunisasi, Konsultasi" value="<?= patientEscape($fieldValue('reasonForVisit')) ?>">
    <small class="form-text text-muted">Bila dikosongkan, diisi "Berobat".</small>
</div>
<div class="mb-3">
    <label for="chiefComplaint<?= $formSuffix ?>" class="form-label">Keluhan</label>
    <input type="text" name="chiefComplaint" id="chiefComplaint<?= $formSuffix ?>" class="form-control" placeholder="Contoh: Demam 2 hari" value="<?= patientEscape($fieldValue('chiefComplaint')) ?>">
</div>
<div class="mb-3">
    <label for="priority<?= $formSuffix ?>" class="form-label">Prioritas <span class="text-danger">*</span></label>
    <select name="priority" id="priority<?= $formSuffix ?>" class="form-select" required>
        <?php foreach (encounterPriorities() as $code => [$label, $meaning]): ?>
            <option value="<?= patientEscape($code) ?>" title="<?= patientEscape($meaning) ?>"<?= $selectedPriority === $code ? ' selected' : '' ?>><?= patientEscape($code . ' - ' . $label) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label for="destination<?= $formSuffix ?>" class="form-label">Tujuan <span class="text-danger">*</span></label>
    <select name="destination" id="destination<?= $formSuffix ?>" class="form-select" required>
        <?php foreach (encounterDestinations() as $code => [$label, $meaning]): ?>
            <option value="<?= patientEscape($code) ?>" title="<?= patientEscape($meaning) ?>"<?= $selectedDestination === $code ? ' selected' : '' ?>><?= patientEscape($code . ' - ' . $label) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label for="polyclinicId<?= $formSuffix ?>" class="form-label">Poliklinik</label>
    <select name="polyclinicId" id="polyclinicId<?= $formSuffix ?>" class="form-select">
        <option value="">Pilih poliklinik</option>
        <?php foreach ($polyclinics as $polyclinic): ?>
            <option value="<?= (int)$polyclinic['polyclinicId'] ?>"<?= (int)($formData['polyclinicId'] ?? 0) === (int)$polyclinic['polyclinicId'] ? ' selected' : '' ?>>
                <?= patientEscape($polyclinic['polyclinicName'] . ' (' . $polyclinic['polyclinicCode'] . ')') ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<!-- Kelas, ruang, dan tempat tidur dimuat bertingkat oleh Kunjungan.js -->
<div class="encounter-inpatient-fields"
    data-class-id="<?= (int)($formData['inpatientClassId'] ?? 0) ?>"
    data-room-id="<?= (int)($formData['inpatientRoomId'] ?? 0) ?>"
    data-bed-id="<?= (int)($formData['inpatientBedId'] ?? 0) ?>">
    <div class="mb-3">
        <label for="inpatientClassId<?= $formSuffix ?>" class="form-label">Kelas Rawat</label>
        <select name="inpatientClassId" id="inpatientClassId<?= $formSuffix ?>" class="form-select encounter-inpatient" data-level="class">
            <option value="">Pilih kelas rawat</option>
        </select>
    </div>
    <div class="mb-3">
        <label for="inpatientRoomId<?= $formSuffix ?>" class="form-label">Ruang Rawat</label>
        <select name="inpatientRoomId" id="inpatientRoomId<?= $formSuffix ?>" class="form-select encounter-inpatient" data-level="room" disabled>
            <option value="">Pilih ruang rawat</option>
        </select>
    </div>
    <div class="mb-3">
        <label for="inpatientBedId<?= $formSuffix ?>" class="form-label">Tempat Tidur</label>
        <select name="inpatientBedId" id="inpatientBedId<?= $formSuffix ?>" class="form-select encounter-inpatient" data-level="bed" disabled>
            <option value="">Pilih tempat tidur</option>
        </select>
    </div>
</div>

<!-- ---------- Asuransi ---------- -->
<div class="mb-3 form-check">
    <input type="checkbox" name="assurance" id="assurance<?= $formSuffix ?>" class="form-check-input encounter-assurance" value="1"<?= $hasAssurance ? ' checked' : '' ?>>
    <label for="assurance<?= $formSuffix ?>" class="form-check-label">Pasien Asuransi</label>
</div>
<div class="mb-3">
    <label for="assuranceName<?= $formSuffix ?>" class="form-label">Nama Asuransi</label>
    <select name="assuranceName" id="assuranceName<?= $formSuffix ?>" class="form-select encounter-select2-assurance"<?= $hasAssurance ? '' : ' disabled' ?>>
        <?php if ($hasAssurance && $fieldValue('assuranceName') !== ''): ?>
            <option value="<?= patientEscape($fieldValue('assuranceName')) ?>" selected><?= patientEscape($fieldValue('assuranceName')) ?></option>
        <?php endif; ?>
    </select>
</div>
<div class="mb-3">
    <label for="assuranceNumber<?= $formSuffix ?>" class="form-label">Nomor Asuransi</label>
    <input type="text" name="assuranceNumber" id="assuranceNumber<?= $formSuffix ?>" class="form-control encounter-assurance-number" maxlength="50" value="<?= patientEscape($hasAssurance ? $fieldValue('assuranceNumber') : '') ?>"<?= $hasAssurance ? '' : ' disabled' ?>>
</div>

<!-- ---------- Kontak Darurat ---------- -->
<div class="mb-3">
    <label for="emergencyContactName<?= $formSuffix ?>" class="form-label">Nama Kontak Darurat</label>
    <input type="text" name="emergencyContactName" id="emergencyContactName<?= $formSuffix ?>" class="form-control" maxlength="100" value="<?= patientEscape($fieldValue('emergencyContactName')) ?>">
</div>
<div class="mb-3">
    <label for="emergencyContactPhone<?= $formSuffix ?>" class="form-label">No Kontak Darurat</label>
    <input type="text" name="emergencyContactPhone" id="emergencyContactPhone<?= $formSuffix ?>" class="form-control encounter-numeric" maxlength="20" inputmode="numeric" pattern="[0-9]*" value="<?= patientEscape($fieldValue('emergencyContactPhone')) ?>">
</div>

<!-- ---------- Pelayanan ---------- -->
<div class="mb-3">
    <label for="medicalPersonelId<?= $formSuffix ?>" class="form-label">Tenaga Medis (DPJP)</label>
    <select name="medicalPersonelId" id="medicalPersonelId<?= $formSuffix ?>" class="form-select encounter-select2-dpjp">
        <?php if (!empty($formData['medicalPersonelId'])): ?>
            <option value="<?= (int)$formData['medicalPersonelId'] ?>" selected><?= patientEscape($formData['attenderName']) ?></option>
        <?php endif; ?>
    </select>
    <small class="form-text text-muted">Disimpan sebagai performer DPJP (ATND). Wajib bila kunjungan dikirim ke SATUSEHAT.</small>
</div>
<div class="mb-3">
    <label for="status<?= $formSuffix ?>" class="form-label">Status <span class="text-danger">*</span></label>
    <select name="status" id="status<?= $formSuffix ?>" class="form-select" required>
        <?php foreach (encounterStatuses() as $code => [$label]): ?>
            <option value="<?= patientEscape($code) ?>"<?= $selectedStatus === $code ? ' selected' : '' ?>><?= patientEscape($label) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label for="satuSehatCode<?= $formSuffix ?>" class="form-label">ID Encounter</label>
    <input type="text" name="satuSehatCode" id="satuSehatCode<?= $formSuffix ?>" class="form-control encounter-ihs" maxlength="50" value="<?= patientEscape($fieldValue('satuSehatCode')) ?>" data-saved="<?= patientEscape($fieldValue('satuSehatCode')) ?>">
    <div class="form-check mt-2">
        <input type="checkbox" name="sendSatusehat" id="sendSatusehat<?= $formSuffix ?>" class="form-check-input encounter-send-satusehat" value="1">
        <label for="sendSatusehat<?= $formSuffix ?>" class="form-check-label">
            <?= $isEditForm ? 'Kirim/perbarui encounter ke SATUSEHAT saat disimpan' : 'Kirim encounter ke SATUSEHAT saat disimpan' ?>
        </label>
    </div>
    <small class="form-text text-muted">Pasien harus memiliki ID IHS, DPJP harus memiliki ID Practitioner, dan poliklinik atau tempat tidur harus memiliki ID Location SATUSEHAT.</small>
</div>
