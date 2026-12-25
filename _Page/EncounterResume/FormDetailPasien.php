<?php
/**
 * FormDetailPasien.php
 * Isi modal detail pasien (klik No.RM). Memakai izin List Patient; NIK disensor 3 digit terakhir.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('List Patient')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

// ---------- Ambil Data ----------
$patientId = encounterResumePostId('patientId');
try {
    $data = $patientId > 0 ? patientGetRecord($patientId) : null;
} catch (Throwable $exception) {
    error_log('[Encounter Resume patient detail] ' . $exception->getMessage());
    $data = null;
}
if (!$data) {
    echo '<div class="alert alert-danger mb-0">Data pasien tidak ditemukan.</div>';
    exit;
}

// ---------- Render ----------
encounterResumeRenderSection('Informasi Pasien');
encounterResumeRenderRows([
    'No.RM'           => patientEscape($data['noMedicalRecord']),
    'ID IHS'          => patientEscape(($data['satuSehatCode'] ?? '') !== '' ? $data['satuSehatCode'] : '-'),
    'NIK'             => patientEscape(encounterResumeMaskNik($data['nik'])),
    'Nama Pasien'     => patientEscape($data['name']),
    'Kategori Pasien' => patientEscape(patientCategoryLabel($data['isInfant'])),
    'Gender'          => patientEscape(patientGenderLabel($data['gender'])),
    'Tempat Lahir'    => patientEscape(($data['birthPlace'] ?? '') !== '' ? $data['birthPlace'] : '-'),
    'Tanggal Lahir'   => patientEscape(patientFormatDate($data['birthDate'])),
    'Usia'            => patientEscape(patientAge($data['birthDate'])),
    'Status'          => '<span class="badge ' . patientStatusBadgeClass($data['medicalRecordStatus']) . '">' . patientEscape($data['medicalRecordStatus']) . '</span>',
]);
exit;
