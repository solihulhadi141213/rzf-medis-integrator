<?php
/**
 * FormHapusQuestionnaireResponseResume.php
 * Menampilkan pratinjau questionnaire response beserta konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = questionnaireResponseResumeLoadForFragment('Hapus Questionnaire Response');
$hasSatusehat = trim((string) ($data['SatuSehatCode'] ?? '')) !== '';
?>
<input type="hidden" name="id_questionnaire_response" value="<?= (int) $data['id_questionnaire_response'] ?>">
<?php
questionnaireResponseResumeRenderSection('Informasi Pasien dan Kunjungan');
questionnaireResponseResumeRenderRows([
    'No.RM'             => questionnaireResponseResumeText($data['noMedicalRecord']),
    'Nama Pasien'       => questionnaireResponseResumeText($data['patientName']),
    'Tanggal Kunjungan' => questionnaireResponseResumeEscape(questionnaireResponseResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    'Tenaga Kesehatan'  => questionnaireResponseResumeText($data['personelName']),
]);
questionnaireResponseResumeRenderResponse($data);
questionnaireResponseResumeRenderRows(['Jumlah Jawaban' => number_format((int) $data['answerCount'], 0, ',', '.')]);
questionnaireResponseResumeRenderMetadata($data);
?>
<?php if ($hasSatusehat): ?>
<div class="alert alert-info mb-0 mt-3">
    <small>
        Questionnaire response ini sudah terkirim ke SATUSEHAT. Status resource QuestionnaireResponse
        <b><?= questionnaireResponseResumeEscape($data['SatuSehatCode']) ?></b> akan diubah menjadi <code>entered-in-error</code> sebelum data lokal dihapus.
        Bila SATUSEHAT gagal diperbarui, penghapusan dibatalkan.
    </small>
</div>
<?php endif; ?>
<div class="alert alert-warning mb-0 mt-3">Data pengisian beserta seluruh jawabannya akan dihapus dan tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php exit; ?>
