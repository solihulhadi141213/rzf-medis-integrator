<?php
/**
 * FormEditObservationResume.php
 * Menampilkan form edit hasil pemeriksaan yang terisi sesuai data terpilih (pasien dan kunjungan tidak dapat diubah).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = observationResumeLoadForFragment('Edit Observation Resume');
?>
<input type="hidden" name="observationResumeId" value="<?= (int) $data['observationResumeId'] ?>">
<?php observationResumeRenderFormFields('edit', $data); ?>
<?php exit; ?>
