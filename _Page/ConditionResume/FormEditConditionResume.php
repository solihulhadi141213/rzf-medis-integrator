<?php
/**
 * FormEditConditionResume.php
 * Menampilkan form edit diagnosis yang terisi sesuai data terpilih (pasien dan kunjungan tidak dapat diubah).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = conditionLoadForFragment('Update Condition');
?>
<input type="hidden" name="diagnosisId" value="<?= (int) $data['diagnosisId'] ?>">
<?php conditionRenderFormFields('edit', $data); ?>
<?php exit; ?>
