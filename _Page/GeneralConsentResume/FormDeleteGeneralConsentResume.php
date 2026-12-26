<?php
/**
 * FormDeleteGeneralConsentResume.php
 * Menampilkan preview dokumen General Consent dan konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = consentLoadForFragment('Delete General Consent Resume');
?>
<input type="hidden" name="id_general_consent" value="<?= (int) $data['id_general_consent'] ?>">
<?php
consentRenderRows([
    'No.RM'             => consentText($data['noMedicalRecord']),
    'Nama Pasien'       => consentText($data['patientName']),
    'Kode Kunjungan'    => consentText($data['EncounterCode']),
    'Tanggal Kunjungan' => patientEscape(patientFormatDateTime($data['registrationDatetime'], 'd/m/Y H:i T')),
    'Tujuan Kunjungan'  => patientEscape(consentDestinationText($data['destination'])),
    'Metode'            => consentText($data['metode_consent']),
    'ID Consent'        => consentText($data['id_consent']),
    'Aturan Kebijakan'  => consentText($data['policy_rule']),
    'Tanggal Dokumen'   => patientEscape(patientFormatDateTime($data['datetime_create'], 'd/m/Y H:i T')),
]);
?>
<div class="alert alert-danger mb-0 mt-3">Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php exit; ?>
