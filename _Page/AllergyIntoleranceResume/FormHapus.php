<?php
/**
 * FormHapus.php
 * Menampilkan preview data alergi dan konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = allergyLoadForFragment('Delete Allergy');
$hasEncounter = !empty($data['encounterId']);
?>
<input type="hidden" name="allergyId" value="<?= (int) $data['allergyId'] ?>">
<?php
allergyRenderRows([
    'No.RM'             => allergyText($data['noMedicalRecord']),
    'Nama Pasien'       => allergyText($data['patientName']),
    'Kode Kunjungan'    => allergyText($data['EncounterCode']),
    'Tanggal Kunjungan' => allergyEscape($hasEncounter ? allergyFormatDate($data['registrationDatetime']) : '-'),
    'Tujuan Kunjungan'  => allergyEscape($hasEncounter ? allergyDestinationLabel($data['destination']) : '-'),
    'Kategori Dokter'   => allergyText($data['medicalPersonelCategory']),
    'Nama Dokter'       => allergyText($data['medicalPersonelName']),
    'Kategori Allergen' => allergyEscape(allergyCategoryLabel($data['allergenCategory'])),
    'Nama Allergen'     => allergyText($data['allergenName']),
]);
?>
<div class="alert alert-danger mb-0 mt-3">Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php exit; ?>
