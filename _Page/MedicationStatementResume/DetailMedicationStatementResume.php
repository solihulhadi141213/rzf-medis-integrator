<?php
/**
 * DetailMedicationStatementResume.php
 * Isi modal detail medication statement: pasien, kunjungan, tenaga kesehatan, kategori, KFA, medication statement, dan metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = medicationStatementResumeLoadForFragment('Detail Medication Statement');

medicationStatementResumeRenderPatient($data);
medicationStatementResumeRenderEncounter($data);
medicationStatementResumeRenderPersonel($data);
medicationStatementResumeRenderCategory($data);
medicationStatementResumeRenderKfa($data);
medicationStatementResumeRenderStatement($data);
medicationStatementResumeRenderMetadata($data);
exit;
