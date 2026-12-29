<?php
/**
 * FormHapusMedicationStatementResume.php
 * Menampilkan pratinjau detail medication statement beserta konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = medicationStatementResumeLoadForFragment('Hapus Medication Statement');
$hasSatusehat = trim((string) ($data['SatuSehatCode'] ?? '')) !== '';
?>
<input type="hidden" name="id_medication_statement" value="<?= (int) $data['id_medication_statement'] ?>">
<?php
medicationStatementResumeRenderSection('Informasi Pasien dan Kunjungan');
medicationStatementResumeRenderRows([
    'No.RM'             => medicationStatementResumeText($data['noMedicalRecord']),
    'Nama Pasien'       => medicationStatementResumeText($data['patientName']),
    'Tanggal Kunjungan' => medicationStatementResumeEscape(medicationStatementResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    'Tenaga Kesehatan'  => medicationStatementResumeText($data['personelName']),
]);
medicationStatementResumeRenderCategory($data);
medicationStatementResumeRenderKfa($data);
medicationStatementResumeRenderStatement($data);
medicationStatementResumeRenderMetadata($data);
?>
<?php if ($hasSatusehat): ?>
<div class="alert alert-info mb-0 mt-3">
    <small>
        Medication statement ini sudah terkirim ke SATUSEHAT. Status resource MedicationStatement
        <b><?= medicationStatementResumeEscape($data['SatuSehatCode']) ?></b> akan diubah menjadi <code>entered-in-error</code> sebelum data lokal dihapus.
        Bila SATUSEHAT gagal diperbarui, penghapusan dibatalkan.
    </small>
</div>
<?php endif; ?>
<div class="alert alert-warning mb-0 mt-3">Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php exit; ?>
