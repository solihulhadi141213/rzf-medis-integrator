<?php
/**
 * DetailConditionResume.php
 * Isi modal detail diagnosis: pasien, kunjungan, diagnosis & tenaga kesehatan, status, dan metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = conditionLoadForFragment('Detail Condition');
$text = static fn($value): string => conditionText($value);

// ---------- Dokter (record tenaga medis bisa sudah dihapus) ----------
$doctor = conditionEscape(conditionDoctorName($data));
if (empty($data['medicalPersonelId']) || trim((string) ($data['doctorName'] ?? '')) === '') {
    $doctor .= ' <small class="text-muted">(data tenaga medis sudah dihapus)</small>';
} elseif ((int) ($data['doctorStatus'] ?? 1) === 0) {
    $doctor .= ' <span class="badge text-bg-danger">Dihapus</span>';
}

conditionRenderSection('Informasi Pasien');
conditionRenderRows([
    'No.RM'         => $text($data['noMedicalRecord']),
    'ID IHS Pasien' => $text($data['patientIhs']),
    'NIK'           => $text($data['patientNik']),
    'Nama Pasien'   => $text($data['patientName']),
    'Gender'        => conditionEscape(conditionGenderLabel($data['patientGender'])),
    'Tanggal Lahir' => conditionEscape(($date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $data['patientBirthDate'])) ? $date->format('d/m/Y') : '-'),
]);

conditionRenderSection('Informasi Kunjungan');
conditionRenderRows([
    'Kode Kunjungan'    => $text($data['EncounterCode']),
    'ID Encounter'      => $text($data['encounterIhs']),
    'Tanggal Kunjungan' => conditionEscape(conditionFormatDate($data['registrationDatetime'])),
    'Tujuan Kunjungan'  => conditionEscape(conditionDestinationLabel($data['destination'])),
    'Status Kunjungan'  => $text($data['encounterStatus']),
]);

conditionRenderSection('Diagnosis dan Tenaga Kesehatan');
conditionRenderRows([
    'Waktu Diagnosis'   => conditionEscape(conditionFormatDate($data['createAt'])),
    'Kategori'          => conditionEscape(conditionLabel(conditionCategories(), $data['category'])),
    'Versi ICD'         => $text($data['icdVersion']),
    'Kode ICD'          => '<b>' . $text($data['icdCode']) . '</b>',
    'Deskripsi'         => $text($data['icdDescription']),
    'Keterangan Dokter' => nl2br($text($data['diagnosisText'])),
    'Dokter'            => $doctor,
    'Kategori Dokter'   => $text($data['medicalPersonelCategory']),
    'ID Practitioner'   => $text($data['id_practitioner']),
]);

conditionRenderSection('Status');
conditionRenderRows([
    'Status Kasus'     => $text($data['caseStatus']),
    'Status Kepastian' => conditionEscape(conditionLabel(conditionCertaintyStatuses(), $data['certaintyStatus'])),
    'ID Condition'     => trim((string) ($data['idCondition'] ?? '')) !== ''
        ? '<span class="text-success">' . conditionEscape($data['idCondition']) . '</span>'
        : '-',
]);

conditionRenderSection('Metadata');
conditionRenderRows([
    'Dibuat' => conditionEscape(conditionFormatDate($data['createAt']) . ' oleh ' . conditionFormatUser($data['createByName'], $data['createBy'])),
    'Diubah' => conditionEscape(conditionFormatDate($data['updateAt']) . ' oleh ' . conditionFormatUser($data['updateByName'], $data['updateBy'])),
]);
exit;
