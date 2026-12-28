<?php
/**
 * DetailCarePlanResume.php
 * Isi modal detail rencana perawatan: pasien, kunjungan, tenaga kesehatan, referensi, rencana perawatan, dan metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = carePlanResumeLoadForFragment('Detail Care Plan');

carePlanResumeRenderPatient($data);
carePlanResumeRenderEncounter($data);
carePlanResumeRenderPersonel($data);
carePlanResumeRenderReference($data);
carePlanResumeRenderCarePlan($data);
carePlanResumeRenderMetadata($data);
exit;
