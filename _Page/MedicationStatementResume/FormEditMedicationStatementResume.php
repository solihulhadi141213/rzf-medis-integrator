<?php
/**
 * FormEditMedicationStatementResume.php
 * Menampilkan form edit medication statement yang terisi sesuai data terpilih (pasien dan kunjungan readonly, K4).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = medicationStatementResumeLoadForFragment('Edit Medication Statement');
?>
<input type="hidden" name="id_medication_statement" value="<?= (int) $data['id_medication_statement'] ?>">
<?php medicationStatementResumeRenderFormFields('edit', $data); ?>
<?php exit; ?>
