<?php
/**
 * FormHapusClinicalImpressionResume.php
 * Menampilkan pratinjau detail clinical impression beserta konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = clinicalImpressionResumeLoadForFragment('Hapus Clinical Impression Resume');
$hasSatusehat = trim((string) ($data['SatuSehatCode'] ?? '')) !== '';
?>
<input type="hidden" name="id_clinical_impression" value="<?= (int) $data['id_clinical_impression'] ?>">
<?php
clinicalImpressionResumeRenderSection('Informasi Pasien dan Kunjungan');
clinicalImpressionResumeRenderRows([
    'No.RM'             => clinicalImpressionResumeText($data['noMedicalRecord']),
    'Nama Pasien'       => clinicalImpressionResumeText($data['patientName']),
    'Tanggal Kunjungan' => clinicalImpressionResumeEscape(clinicalImpressionResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    'Tenaga Kesehatan'  => clinicalImpressionResumeText($data['personelName']),
]);
clinicalImpressionResumeRenderReference($data);
clinicalImpressionResumeRenderClinicalImpression($data);
clinicalImpressionResumeRenderInvestigations($data);
clinicalImpressionResumeRenderMetadata($data);
?>
<?php if ($hasSatusehat): ?>
<div class="alert alert-warning mb-0 mt-3">
    <small>
        Clinical impression ini sudah terkirim ke SATUSEHAT. Status resource ClinicalImpression
        <b><?= clinicalImpressionResumeEscape($data['SatuSehatCode']) ?></b> akan diubah menjadi <code>entered-in-error</code> sebelum data lokal dihapus.
        Bila SATUSEHAT gagal diperbarui, penghapusan dibatalkan.
    </small>
</div>
<?php endif; ?>
<div class="alert alert-danger mb-0 mt-3">Data yang anda hapus (beserta seluruh investigasinya) tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php exit; ?>
