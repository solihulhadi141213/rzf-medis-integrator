<?php
/**
 * FormDetail.php
 * Menampilkan detail data alergi: pasien, kunjungan, dokter, allergy intolerance, dan metadata.
 * Memakai izin List Allergy karena tidak ada izin Detail Allergy.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = allergyLoadForFragment('List Allergy');
$hasEncounter = !empty($data['encounterId']);
$hasPersonel  = !empty($data['medicalPersonelId']);

// ---------- Informasi Pasien ----------
allergyRenderSection('Informasi Pasien');
allergyRenderRows([
    'No.RM'            => allergyText($data['noMedicalRecord']),
    'ID IHS'           => allergyText($data['patientIhs']),
    'NIK'              => allergyText($data['patientNik']),
    'Nama Pasien'      => allergyText($data['patientName']),
    'Gender'           => allergyEscape(allergyGenderLabel($data['patientGender'])),
    'Usia Sekarang'    => allergyEscape(allergyAge($data['patientBirthDate'])),
    'Usia Saat Datang' => allergyEscape($hasEncounter ? allergyAgeAtVisit($data['patientBirthDate'], $data['registrationDatetime']) : '-'),
    'Status'           => allergyText($data['medicalRecordStatus']),
]);

// ---------- Informasi Kunjungan ----------
allergyRenderSection('Informasi Kunjungan');
if ($hasEncounter) {
    allergyRenderRows([
        'Kode Kunjungan'    => allergyText($data['EncounterCode']),
        'ID Encounter'      => allergyText($data['encounterIhs']),
        'Tanggal Kunjungan' => allergyEscape(allergyFormatDate($data['registrationDatetime'])),
        'Tujuan Kunjungan'  => allergyEscape(allergyDestinationLabel($data['destination'])),
    ]);
} else {
    echo '<p class="text-muted mb-2">Tidak terkait kunjungan.</p>';
}

// ---------- Dokter Yang Memberikan Pernyataan ----------
allergyRenderSection('Dokter Yang Memberikan Pernyataan');
if ($hasPersonel) {
    allergyRenderRows([
        'Kode Dokter' => allergyText($data['medicalPersonelCode']),
        'ID IHS'      => allergyText($data['id_practitioner']),
        'Kategori'    => allergyText($data['medicalPersonelCategory']),
        'Nama Dokter' => allergyText($data['medicalPersonelName']),
    ]);
} else {
    echo '<p class="text-muted mb-2">Dokter belum dipilih.</p>';
}

// ---------- Allergy Intolerance ----------
allergyRenderSection('Allergy Intolerance');
allergyRenderRows([
    'ID Allergy'        => allergyText($data['satuSehatCode']),
    'Kategori Allergen' => allergyEscape(allergyCategoryLabel($data['allergenCategory'])),
    'Nama Allergen'     => allergyText($data['allergenName']),
    'Kode Allergen'     => allergyText($data['allergenCode']),
    'Display Allergen'  => allergyText($data['allergenDisplay']),
    'System Allergen'   => allergyText($data['allergenSystem']),
    'Deskripsi'         => nl2br(allergyText($data['allergyDescription'])),
    'Status Klinis'     => allergyClinicalBadge($data['clinicalStatus']),
    'Status Verifikasi' => allergyVerificationBadge($data['verificationStatus']),
]);

// ---------- Metadata ----------
allergyRenderSection('Metadata');
allergyRenderRows([
    'Dibuat Pada' => allergyEscape(allergyFormatDate($data['createAt'])),
    'Dibuat Oleh' => allergyEscape(allergyFormatUser($data['createByName'], $data['createBy'])),
    'Diubah Pada' => allergyEscape(allergyFormatDate($data['updateAt'])),
    'Diubah Oleh' => allergyEscape(allergyFormatUser($data['updateByName'], $data['updateBy'])),
]);
exit;
