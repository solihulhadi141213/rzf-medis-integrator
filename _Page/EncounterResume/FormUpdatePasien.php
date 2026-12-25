<?php
/**
 * FormUpdatePasien.php
 * Isi modal update ID IHS pasien (klik badge No ID pada kolom ID IHS). Memakai izin Update Patient.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Update Patient')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

// ---------- Ambil Data ----------
$patientId = encounterResumePostId('patientId');
try {
    $stmt = $Conn->prepare('SELECT patientId, noMedicalRecord, nik, name, isInfant, satuSehatCode FROM patient WHERE patientId = :id LIMIT 1');
    $stmt->execute([':id' => $patientId]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Encounter Resume patient IHS form] ' . $exception->getMessage());
    $data = null;
}
if (!$data) {
    echo '<div class="alert alert-danger mb-0">Data pasien tidak ditemukan.</div>';
    exit;
}
$nikValid = preg_match('/^[0-9]{16}$/', (string) ($data['nik'] ?? '')) === 1;
?>
<input type="hidden" name="patientId" value="<?= (int) $data['patientId'] ?>">
<?php
encounterResumeRenderSection('Informasi Pasien');
encounterResumeRenderRows([
    'No.RM'       => patientEscape($data['noMedicalRecord']),
    'NIK Pasien'  => patientEscape(($data['nik'] ?? '') !== '' ? $data['nik'] : '-'),
    'Nama Pasien' => patientEscape($data['name']),
    'Kategori'    => patientEscape(patientCategoryLabel($data['isInfant'])),
]);
?>
<div class="mt-3">
    <label class="form-label" for="er_patient_ihs">ID IHS <span class="text-danger">*</span></label>
    <div class="input-group">
        <input type="text" class="form-control" id="er_patient_ihs" name="satuSehatCode" maxlength="50" value="<?= patientEscape($data['satuSehatCode']) ?>" required>
        <button type="button" class="btn btn-outline-primary er-search-ihs"<?= $nikValid ? '' : ' disabled' ?>>
            <i class="bi bi-search me-1" aria-hidden="true"></i>Cari
        </button>
    </div>
    <small class="form-text text-muted">
        <?= $nikValid
            ? 'Cari ID IHS dari SATUSEHAT berdasarkan ' . ((int) $data['isInfant'] === 1 ? 'NIK ibu (pasien bayi)' : 'NIK pasien') . ', atau isi manual.'
            : 'NIK pasien belum 16 digit, sehingga pencarian tidak tersedia. ID IHS dapat diisi manual.' ?>
    </small>
    <div class="er-ihs-result mt-2"></div>
</div>
<?php exit; ?>
