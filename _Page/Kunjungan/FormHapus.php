<?php
/**
 * FormHapus.php
 * Preview data kunjungan yang akan dihapus beserta konfirmasi.
 */

require_once __DIR__ . '/Common.php';

$data = encounterLoadForFragment('Delete Encounter');

$fields = [
    'No.RM'             => $data['noMedicalRecord'],
    'No.Kunjungan'      => $data['EncounterCode'],
    'Kategori Pasien'   => patientCategoryLabel($data['isInfant']),
    'Nama Pasien'       => $data['patientName'],
    'Tanggal Kunjungan' => patientFormatDateTime($data['registrationDatetime'], 'd/m/Y H:i T'),
    'Tujuan Kunjungan'  => encounterDestinationLabel($data['destination']),
    'Poliklinik'        => $data['polyclinicName'],
    'Kelas/Ruang Rawat' => encounterRoomLabel($data),
    'Status Kunjungan'  => encounterStatusLabel($data['status']),
];
?>
<input type="hidden" name="csrf_token" value="<?= patientEscape(encounterCsrfToken()) ?>">
<input type="hidden" name="encounterId" value="<?= (int)$data['encounterId'] ?>">
<div class="row g-2 mb-3">
    <?php foreach ($fields as $label => $value): ?>
        <div class="col-5 small text-muted"><?= patientEscape($label) ?></div>
        <div class="col-7 text-break"><?= patientEscape(($value ?? '') !== '' ? $value : '-') ?></div>
    <?php endforeach; ?>
</div>
<div class="alert alert-warning text-center mb-0">
    Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini
</div>
