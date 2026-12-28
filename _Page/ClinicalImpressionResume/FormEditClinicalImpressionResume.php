<?php
/**
 * FormEditClinicalImpressionResume.php
 * Menampilkan form edit clinical impression yang terisi sesuai data terpilih (pasien dan kunjungan tidak dapat diubah, K11).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = clinicalImpressionResumeLoadForFragment('Edit Clinical Impression Resume');
try {
    $data['investigations'] = clinicalImpressionResumeInvestigationLabels($data['investigations'], (int) $data['patientId'], (int) $data['encounterId']);
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume edit labels] ' . $exception->getMessage());
}
?>
<input type="hidden" name="id_clinical_impression" value="<?= (int) $data['id_clinical_impression'] ?>">
<?php clinicalImpressionResumeRenderFormFields('edit', $data); ?>
<?php exit; ?>
