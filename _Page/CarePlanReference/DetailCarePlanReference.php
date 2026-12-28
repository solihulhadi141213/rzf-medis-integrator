<?php
/**
 * DetailCarePlanReference.php
 * Fragmen detail referensi rencana perawatan: informasi referensi, pemakaian, dan metadata.
 */

require_once __DIR__ . '/Common.php';

$data = carePlanReferenceLoadForFragment('Detail Care Plan Reference');

try {
    $usageText = carePlanReferenceUsageCount((int) $data['CarePlanReferenceId']) . ' data care plan';
} catch (Throwable $exception) {
    error_log('[CarePlanReference detail] ' . $exception->getMessage());
    $usageText = 'Tidak dapat dihitung';
}

carePlanReferenceRenderSummary($data);
carePlanReferenceRenderRows(['Pemakaian' => carePlanReferenceEscape($usageText)]);
carePlanReferenceRenderMetadata($data);
