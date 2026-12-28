<?php
/**
 * FormHapusCarePlanResume.php
 * Menampilkan pratinjau detail rencana perawatan beserta konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = carePlanResumeLoadForFragment('Delete Care Plan');
$hasSatusehat = trim((string) ($data['SatuSehatCode'] ?? '')) !== '';
?>
<input type="hidden" name="CarePlanId" value="<?= (int) $data['CarePlanId'] ?>">
<?php
carePlanResumeRenderSection('Informasi Pasien dan Kunjungan');
carePlanResumeRenderRows([
    'No.RM'             => carePlanResumeText($data['noMedicalRecord']),
    'Nama Pasien'       => carePlanResumeText($data['patientName']),
    'Tanggal Kunjungan' => carePlanResumeEscape(carePlanResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    'Tenaga Kesehatan'  => carePlanResumeText($data['personelName']),
]);
carePlanResumeRenderReference($data);
carePlanResumeRenderCarePlan($data);
carePlanResumeRenderMetadata($data);
?>
<?php if ($hasSatusehat): ?>
<div class="alert alert-warning mb-0 mt-3">
    <small>
        Rencana perawatan ini sudah terkirim ke SATUSEHAT. Status resource CarePlan
        <b><?= carePlanResumeEscape($data['SatuSehatCode']) ?></b> akan diubah menjadi <code>entered-in-error</code> sebelum data lokal dihapus.
        Bila SATUSEHAT gagal diperbarui, penghapusan dibatalkan.
    </small>
</div>
<?php endif; ?>
<div class="alert alert-danger mb-0 mt-3">Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php exit; ?>
