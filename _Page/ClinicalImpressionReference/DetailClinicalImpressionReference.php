<?php
/**
 * DetailClinicalImpressionReference.php
 * Fragmen detail referensi evaluasi klinis: informasi referensi, pemakaian, dan metadata.
 */

require_once __DIR__ . '/Common.php';

$data = clinicalImpressionReferenceLoadForFragment('Detail Clinical Impression Reference');

try {
    $usageText = clinicalImpressionReferenceUsageCount((int) $data['id_clinical_impression_reference']) . ' data clinical impression';
} catch (Throwable $exception) {
    error_log('[ClinicalImpressionReference detail] ' . $exception->getMessage());
    $usageText = 'Tidak dapat dihitung';
}

clinicalImpressionReferenceRenderSummary($data);
clinicalImpressionReferenceRenderRows(['Pemakaian' => clinicalImpressionReferenceEscape($usageText)]);
clinicalImpressionReferenceRenderMetadata($data);
