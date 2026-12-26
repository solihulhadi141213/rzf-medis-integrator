<?php
/**
 * FormCreateGeneralConsentResume.php
 * Isi modal buat dokumen General Consent untuk kunjungan terpilih.
 * Petugas edukasi diisi dari akun yang login (NIK dari tenaga medis yang terhubung ke akun).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Creat General Consent Resume')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

// ---------- Ambil Data ----------
$encounterId = consentPostId('encounterId');
$encounter = null;
$existing = false;
$officer = ['id' => 0, 'name' => '', 'nik' => ''];
try {
    $encounter = $encounterId > 0 ? consentGetEncounter($encounterId) : null;
    if ($encounter) {
        $check = $Conn->prepare('SELECT 1 FROM general_consent WHERE encounterId = :id LIMIT 1');
        $check->execute([':id' => $encounterId]);
        $existing = (bool) $check->fetchColumn();
    }
    $officer = consentCurrentOfficer();
} catch (Throwable $exception) {
    error_log('[General Consent create form] ' . $exception->getMessage());
}
if (!$encounter) {
    echo '<div class="alert alert-danger mb-0">Data kunjungan tidak ditemukan.</div>';
    exit;
}
if ($existing) {
    echo '<div class="alert alert-warning mb-0">Kunjungan ini sudah memiliki dokumen General Consent.</div>';
    exit;
}
?>
<input type="hidden" name="encounterId" value="<?= (int) $encounter['encounterId'] ?>">
<div class="gc-create-state d-none"
     data-patient-name="<?= patientEscape($encounter['patientName']) ?>"
     data-patient-nik="<?= patientEscape($encounter['patientNik']) ?>"></div>
<div class="row g-3">
    <!-- ========== Kunjungan (readonly) ========== -->
    <div class="col-12"><h6 class="fw-semibold mb-0">Kunjungan</h6></div>
    <div class="col-12">
        <label class="form-label" for="gc_noMedicalRecord">No.RM</label>
        <input type="text" class="form-control" id="gc_noMedicalRecord" value="<?= patientEscape($encounter['noMedicalRecord']) ?>" readonly>
    </div>
    <div class="col-12">
        <label class="form-label" for="gc_name">Nama Pasien</label>
        <input type="text" class="form-control" id="gc_name" value="<?= patientEscape($encounter['patientName']) ?>" readonly>
    </div>
    <div class="col-12">
        <label class="form-label" for="gc_registrationDatetime">Tgl.Kunjungan</label>
        <input type="text" class="form-control" id="gc_registrationDatetime" value="<?= patientEscape(patientFormatDateTime($encounter['registrationDatetime'], 'd/m/Y H:i T')) ?>" readonly>
    </div>
    <div class="col-12">
        <label class="form-label" for="gc_destination">Tujuan</label>
        <input type="text" class="form-control" id="gc_destination" value="<?= patientEscape(consentDestinationText($encounter['destination'])) ?>" readonly>
    </div>

    <!-- ========== Petugas Edukasi ========== -->
    <div class="col-12"><h6 class="fw-semibold mb-0 mt-2">Petugas Edukasi</h6></div>
    <div class="col-12">
        <input type="hidden" name="petugas_edukasi_id" value="<?= (int) $officer['id'] ?>">
        <label class="form-label" for="gc_petugas_nama">Nama Petugas <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="gc_petugas_nama" name="petugas_edukasi_nama" maxlength="255" value="<?= patientEscape($officer['name']) ?>" required>
    </div>
    <div class="col-12">
        <label class="form-label" for="gc_petugas_nik">NIK Petugas</label>
        <input type="text" class="form-control" id="gc_petugas_nik" name="petugas_edukasi_nik" maxlength="16" inputmode="numeric" value="<?= patientEscape($officer['nik']) ?>">
        <small class="form-text text-muted">Terisi dari data tenaga medis yang terhubung ke akun anda. Kosongkan bila tidak ada.</small>
    </div>

    <!-- ========== Pihak Pasien ========== -->
    <div class="col-12"><h6 class="fw-semibold mb-0 mt-2">Pemberi Pernyataan</h6></div>
    <div class="col-12">
        <label class="form-label" for="gc_penandatangan_tipe">Pihak Pasien <span class="text-danger">*</span></label>
        <select class="form-select gc-signer-type" id="gc_penandatangan_tipe" name="penandatangan_tipe" required>
            <option value="">Pilih Pihak Pasien</option>
            <?php foreach (consentSignerTypes() as $type): ?>
                <option value="<?= patientEscape($type) ?>"><?= patientEscape($type) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label" for="gc_penandatangan_nama">Nama Pemberi Pernyataan <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="gc_penandatangan_nama" name="penandatangan_nama" maxlength="255" required>
    </div>
    <div class="col-12">
        <label class="form-label" for="gc_penandatangan_nik">NIK Pemberi Pernyataan</label>
        <input type="text" class="form-control" id="gc_penandatangan_nik" name="penandatangan_nik" maxlength="16" inputmode="numeric">
        <small class="form-text text-muted">Bila pihak pasien adalah pasien sendiri, nama dan NIK terisi dari data pasien.</small>
    </div>

    <!-- ========== Kebijakan dan Pernyataan ========== -->
    <div class="col-12"><h6 class="fw-semibold mb-0 mt-2">Persetujuan</h6></div>
    <div class="col-12">
        <label class="form-label d-block">Aturan Kebijakan <span class="text-danger">*</span></label>
        <?php foreach (consentPolicyRules() as $rule => $label): ?>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="policy_rule" id="gc_policy_<?= patientEscape($rule) ?>" value="<?= patientEscape($rule) ?>" required>
                <label class="form-check-label" for="gc_policy_<?= patientEscape($rule) ?>"><?= patientEscape($label) ?></label>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="col-12">
        <label class="form-label d-block">Pernyataan <span class="text-danger">*</span></label>
        <?php foreach (consentStatements() as $index => $statement): ?>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="pernyataan_pasien[]" id="gc_statement_<?= (int) $index ?>" value="<?= (int) $index ?>" required>
                <label class="form-check-label" for="gc_statement_<?= (int) $index ?>"><?= patientEscape($statement) ?></label>
            </div>
        <?php endforeach; ?>
        <small class="form-text text-muted">Seluruh pernyataan wajib disetujui.</small>
    </div>
</div>
<?php exit; ?>
