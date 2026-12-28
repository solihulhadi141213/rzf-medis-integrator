<?php
/**
 * DetailClinicalImpressionResume.php
 * Isi modal detail clinical impression: pasien, kunjungan, tenaga kesehatan, referensi, clinical impression,
 * investigasi, dan metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = clinicalImpressionResumeLoadForFragment('Detail Clinical Impression Resume');
try {
    $data['investigations'] = clinicalImpressionResumeInvestigationLabels($data['investigations'], (int) $data['patientId'], (int) $data['encounterId']);
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume detail labels] ' . $exception->getMessage());
}

clinicalImpressionResumeRenderPatient($data);
clinicalImpressionResumeRenderEncounter($data);
clinicalImpressionResumeRenderPersonel($data);
clinicalImpressionResumeRenderReference($data);
clinicalImpressionResumeRenderClinicalImpression($data);
clinicalImpressionResumeRenderInvestigations($data);
clinicalImpressionResumeRenderMetadata($data);
exit;
