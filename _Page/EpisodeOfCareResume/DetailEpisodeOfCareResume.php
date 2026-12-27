<?php
/**
 * DetailEpisodeOfCareResume.php
 * Isi modal detail episode of care: pasien, kunjungan awal, diagnosis, referensi, tenaga medis,
 * periode, status, ID SATUSEHAT, dan metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = eocResumeLoadForFragment('Detail Episode Of Care');
$text = static fn($value): string => eocResumeText($value);

eocResumeRenderSection('Informasi Pasien');
eocResumeRenderRows([
    'No.RM'         => $text($data['noMedicalRecord']),
    'ID IHS Pasien' => $text($data['patientIhs']),
    'NIK'           => $text($data['patientNik']),
    'Nama Pasien'   => $text($data['patientName']),
    'Gender'        => eocResumeEscape(eocResumeGenderLabel($data['patientGender'])),
    'Tanggal Lahir' => eocResumeEscape(eocResumeFormatDay($data['patientBirthDate'])),
]);

eocResumeRenderSection('Informasi Kunjungan Awal');
eocResumeRenderRows([
    'Kode Kunjungan'    => $text($data['EncounterCode']),
    'ID Encounter'      => $text($data['encounterIhs']),
    'Tanggal Kunjungan' => eocResumeEscape(eocResumeFormatDate($data['registrationDatetime'])),
    'Tujuan Kunjungan'  => eocResumeEscape(eocResumeDestinationLabel($data['destination'])),
    'Status Kunjungan'  => $text($data['encounterStatus']),
]);

eocResumeRenderSection('Informasi Diagnosis');
eocResumeRenderRows([
    'Kode ICD'        => $text(trim($data['icdVersion'] . ' ' . $data['icdCode'])),
    'Deskripsi'       => $text($data['icdDescription']),
    'Kategori'        => eocResumeEscape(eocResumeLabel(eocResumeDiagnosisCategories(), $data['diagnosisCategory'])),
    'Status Kasus'    => $text($data['caseStatus']),
    'Kepastian'       => $text($data['certaintyStatus']),
    'ID Condition'    => $text($data['idCondition']),
]);

eocResumeRenderReference($data);

eocResumeRenderSection('Informasi Tenaga Medis');
$personelName = $text($data['personelName']);
if (empty($data['medicalPersonelId'])) {
    $personelName .= ' <small class="text-muted">(data tenaga medis sudah dihapus)</small>';
} elseif ((int) ($data['personelStatus'] ?? 1) === 0) {
    $personelName .= ' <span class="badge text-bg-danger">Dihapus</span>';
}
eocResumeRenderRows([
    'Nama'            => $personelName,
    'Kategori'        => $text($data['medicalPersonelCategory']),
    'NIK'             => eocResumeEscape(eocResumeMaskNik($data['personelNik'])),
    'ID Practitioner' => $text($data['id_practitioner']),
]);

eocResumeRenderSection('Periode dan Status');
eocResumeRenderRows([
    'Tanggal Mulai'      => eocResumeEscape(eocResumeFormatDay($data['episodeOfCareStart'])),
    'Tanggal Selesai'    => eocResumeEscape(eocResumeFormatDay($data['episodeOfCareEnd'])),
    'Status'             => eocResumeStatusBadge($data['episodeOfCareStatus']),
    'Kunjungan Terikat'  => eocResumeEscape((string) (int) $data['linkedCount']),
    'ID Episode Of Care' => trim((string) ($data['satuSehatCode'] ?? '')) !== ''
        ? '<span class="text-success">' . eocResumeEscape($data['satuSehatCode']) . '</span>'
        : '-',
]);

eocResumeRenderSection('Metadata');
eocResumeRenderRows([
    'Kode Lokal' => $text($data['episodeOfCareCode']),
    'Dibuat'     => eocResumeEscape(eocResumeFormatDate($data['createAt']) . ' oleh ' . eocResumeFormatUser($data['createByName'], $data['createBy'])),
    'Diubah'     => eocResumeEscape(eocResumeFormatDate($data['updateAt']) . ' oleh ' . eocResumeFormatUser($data['updateByName'], $data['updateBy'])),
]);
exit;
