<?php
/**
 * DetailObservationResume.php
 * Isi modal detail hasil pemeriksaan: pasien, kunjungan, waktu & tenaga kesehatan, pemeriksaan & hasil, metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = observationResumeLoadForFragment('Detail Observation Resume');
$text = static fn($value): string => observationResumeText($value);

// ---------- Tenaga medis (nama tersalin bila record tenaga medis sudah dihapus) ----------
$personel = observationEscape(observationResumePersonelName($data) ?: '-');
if (empty($data['medicalPersonelId']) || trim((string) ($data['personelCurrentName'] ?? '')) === '') {
    $personel .= ' <small class="text-muted">(data tenaga medis sudah dihapus)</small>';
}

// ---------- Interpretasi ----------
$interpretation = ['Interpretasi' => observationEscape(observationResumeInterpretationText($data))];
if (!empty($data['InterpertationByRange'])) {
    $interpretation += [
        'Nilai Rujukan'       => observationEscape(observationRangeText([
            'minValue' => $data['rangeMin'], 'maxValue' => $data['rangeMax'], 'rangeOperator' => $data['rangeOperator'],
        ], (string) ($data['unitName'] ?? ''))),
        'Display / Kode'      => $text(trim(($data['rangeDisplay'] ?? '') . ' / ' . ($data['rangeCode'] ?? ''), ' /')),
        'System Interpretasi' => $text($data['rangeSystem']),
    ];
} elseif (!empty($data['InterpertationByCoded'])) {
    $interpretation += [
        'Display / Kode' => $text(trim(($data['codedDisplay'] ?? '') . ' / ' . ($data['codedCode'] ?? ''), ' /')),
        'System Kode'    => $text($data['codedSystem']),
    ];
}
$ageGroup = !empty($data['InterpertationByAge'])
    ? observationAgeLabel(['ageCategory' => $data['ageCategory'], 'ageMin' => $data['ageMin'], 'ageMax' => $data['ageMax'], 'ageUnit' => $data['ageUnit']])
    : '-';

observationResumeRenderSection('Informasi Pasien');
observationResumeRenderRows([
    'No.RM'             => $text($data['noMedicalRecord']),
    'ID IHS Pasien'     => $text($data['patientIhs']),
    'NIK'               => $text($data['patientNik']),
    'Nama Pasien'       => $text($data['patientName']),
    'Gender'            => observationEscape(observationResumeGenderLabel($data['patientGender'])),
    'Tanggal Lahir'     => observationEscape(($date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $data['patientBirthDate'])) ? $date->format('d/m/Y') : '-'),
    'Usia Saat Periksa' => observationEscape(observationResumeAgeText($data['patientBirthDate'], $data['observationAt'])),
]);

observationResumeRenderSection('Informasi Kunjungan');
observationResumeRenderRows([
    'Kode Kunjungan'    => $text($data['EncounterCode']),
    'ID Encounter'      => $text($data['encounterIhs']),
    'Tanggal Kunjungan' => observationEscape(observationResumeFormatDate($data['registrationDatetime'])),
    'Tujuan Kunjungan'  => observationEscape(observationResumeDestinationLabel($data['destination'])),
]);

observationResumeRenderSection('Waktu Pemeriksaan dan Tenaga Kesehatan');
observationResumeRenderRows([
    'Waktu Periksa'          => observationEscape(observationResumeFormatDate($data['observationAt'])),
    'Tenaga Medis'           => $personel,
    'Kategori Tenaga Medis'  => $text($data['medicalPersonelCategory']),
    'ID Practitioner'        => $text($data['id_practitioner']),
]);

observationResumeRenderSection('Pemeriksaan dan Hasil');
observationResumeRenderRows([
    'Kategori'           => $text($data['categoryName']),
    'Pemeriksaan'        => $text($data['observationName']) . ((int) $data['referenceStatus'] !== 1 ? ' <span class="badge text-bg-danger">Deleted</span>' : ''),
    'Kode / Display'     => $text(trim(($data['observationCode'] ?? '') . ' / ' . ($data['observationDisplay'] ?? ''), ' /')),
    'System Pemeriksaan' => $text($data['observationSystem']),
    'Tipe Hasil'         => observationEscape(observationResultTypes()[$data['resultType']] ?? $data['resultType']),
    'Hasil'              => '<b>' . observationEscape(observationResumeResultText($data)) . '</b>',
    'Kelompok Usia'      => observationEscape($ageGroup),
] + $interpretation + [
    'Keterangan'         => nl2br($text($data['OtherDetail'])),
]);

observationResumeRenderSection('Metadata');
observationResumeRenderRows([
    'ID Observation' => trim((string) ($data['satuSehatCode'] ?? '')) !== ''
        ? '<span class="text-success">' . observationEscape($data['satuSehatCode']) . '</span>'
        : '-',
    'Dibuat'         => observationEscape(observationResumeFormatDate($data['createAt']) . ' oleh ' . observationFormatUser($data['createByName'], $data['createBy'])),
    'Diubah'         => observationEscape(observationResumeFormatDate($data['updateAt']) . ' oleh ' . observationFormatUser($data['updateByName'], $data['updateBy'])),
]);
exit;
