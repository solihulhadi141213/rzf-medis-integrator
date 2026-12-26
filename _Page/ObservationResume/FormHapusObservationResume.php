<?php
/**
 * FormHapusObservationResume.php
 * Menampilkan preview hasil pemeriksaan dan konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = observationResumeLoadForFragment('Hapus Observation Resume');
$hasSatusehat = trim((string) ($data['satuSehatCode'] ?? '')) !== '';
?>
<input type="hidden" name="observationResumeId" value="<?= (int) $data['observationResumeId'] ?>">
<?php
observationResumeRenderRows([
    'No.RM'          => observationResumeText($data['noMedicalRecord']),
    'Nama Pasien'    => observationResumeText($data['patientName']),
    'Tgl.Kunjungan'  => observationEscape(observationResumeFormatDate($data['registrationDatetime'])),
    'Waktu Periksa'  => observationEscape(observationResumeFormatDate($data['observationAt'])),
    'Kategori'       => observationResumeText($data['categoryName']),
    'Pemeriksaan'    => observationResumeText($data['observationName']),
    'Hasil'          => observationEscape(observationResumeResultText($data)),
    'Interpretasi'   => observationEscape(observationResumeInterpretationText($data)),
    'Tenaga Medis'   => observationEscape(observationResumePersonelName($data) ?: '-'),
    'ID Observation' => observationResumeText($data['satuSehatCode']),
]);
?>
<?php if ($hasSatusehat): ?>
<div class="alert alert-warning mb-0 mt-3">
    Hasil pemeriksaan ini sudah terkirim ke SATUSEHAT. Status <i>resource Observation</i>
    <b><?= observationEscape($data['satuSehatCode']) ?></b> akan diubah menjadi <code>entered-in-error</code> sebelum data lokal dihapus.
    Bila SATUSEHAT gagal diperbarui, penghapusan dibatalkan.
</div>
<?php endif; ?>
<div class="alert alert-danger mb-0 mt-3">Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php exit; ?>
