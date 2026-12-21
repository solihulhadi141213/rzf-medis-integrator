<?php
/**
 * FormHapus.php
 * Menampilkan ringkasan pasien dan konfirmasi penghapusan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Delete Patient')) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Access denied.</div>');
}

// ---------- Ambil Data ----------
$id = filter_var($_POST['patientId'] ?? '', FILTER_VALIDATE_INT);
try {
    $data = $id && $id > 0 ? patientGetRecord((int)$id) : null;
} catch (Throwable $exception) {
    error_log('[Patient delete form] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger">Unable to load the patient record.</div>');
}
if (!$data) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Patient was not found.</div>');
}

$fields = [
    'No.RM'           => $data['noMedicalRecord'],
    'Kategori Pasien' => (int)$data['isInfant'] === 1 ? 'Bayi' : 'Bukan Bayi',
    'Nama Pasien'     => $data['name'],
    'Gender'          => patientGenderLabel($data['gender']),
    'Tempat Lahir'    => $data['birthPlace'],
    'Tanggal Lahir'   => patientFormatDate($data['birthDate']),
    'Usia'            => patientAge($data['birthDate']),
    'Status RM'       => $data['medicalRecordStatus'],
];
?>
<input type="hidden" name="csrf_token" value="<?= patientEscape(patientCsrfToken()) ?>">
<input type="hidden" name="patientId" value="<?= (int)$data['patientId'] ?>">
<div class="row g-2 mb-3">
    <?php foreach ($fields as $label => $value): ?>
        <div class="col-5 small text-muted"><?= patientEscape($label) ?></div>
        <div class="col-7 text-break"><?= patientEscape(($value ?? '') !== '' ? $value : '-') ?></div>
    <?php endforeach; ?>
</div>
<div class="alert alert-warning text-center mb-0">
    Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?
</div>
