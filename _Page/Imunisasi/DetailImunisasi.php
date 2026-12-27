<?php
/**
 * DetailImunisasi.php
 * Isi modal detail imunisasi: pasien, kunjungan, referensi vaksin, imunisasi, body site, tenaga medis, catatan, metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = imunisasiLoadForFragment('Detail Imunisasi');
$text = static fn($value): string => imunisasiText($value);

imunisasiRenderSection('Informasi Pasien');
imunisasiRenderRows([
    'No.RM'         => $text($data['noMedicalRecord']),
    'ID IHS Pasien' => $text($data['patientIhs']),
    'NIK'           => $text($data['patientNik']),
    'Nama Pasien'   => $text($data['patientName']),
    'Gender'        => imunisasiEscape(imunisasiGenderLabel($data['patientGender'])),
    'Tanggal Lahir' => imunisasiEscape(imunisasiFormatDay($data['patientBirthDate'])),
]);

imunisasiRenderSection('Informasi Kunjungan');
imunisasiRenderRows([
    'Kode Kunjungan'    => $text($data['EncounterCode']),
    'ID Encounter'      => $text($data['encounterIhs']),
    'Tanggal Kunjungan' => imunisasiEscape(imunisasiFormatDate($data['registrationDatetime'])),
    'Tujuan Kunjungan'  => imunisasiEscape(imunisasiDestinationLabel($data['destination'])),
    'Status Kunjungan'  => $text($data['encounterStatus']),
]);

imunisasiRenderReference($data);
imunisasiRenderImmunization($data);

imunisasiRenderSection('Informasi Body Site');
imunisasiRenderRows([
    'Nama'    => $text($data['body_site_nama']),
    'Display' => $text($data['body_site_display']),
    'Kode'    => $text($data['body_site_code']),
    'System'  => $text($data['body_site_system']),
]);

imunisasiRenderSection('Informasi Tenaga Medis');
$personelName = $text($data['personelName']);
if (empty($data['medicalPersonelId'])) {
    $personelName .= ' <small class="text-muted">(data tenaga medis sudah dihapus)</small>';
} elseif ((int) ($data['personelStatus'] ?? 1) === 0) {
    $personelName .= ' <span class="badge text-bg-danger">Dihapus</span>';
}
imunisasiRenderRows([
    'Nama'            => $personelName,
    'Kategori'        => $text($data['medicalPersonelCategory']),
    'NIK'             => imunisasiEscape(imunisasiMaskNik($data['personelNik'])),
    'ID Practitioner' => $text($data['id_practitioner']),
]);

imunisasiRenderSection('Catatan');
echo '<p class="mb-0 text-break">' . nl2br($text($data['catatan'])) . '</p>';

imunisasiRenderSection('Metadata');
imunisasiRenderRows([
    'Dibuat' => imunisasiEscape(imunisasiFormatDate($data['CreateAt']) . ' oleh ' . imunisasiFormatUser($data['createByName'], $data['CreateBy'])),
    'Diubah' => imunisasiEscape(imunisasiFormatDate($data['UpdateAt']) . ' oleh ' . imunisasiFormatUser($data['updateByName'], $data['UpdateBy'])),
]);
exit;
