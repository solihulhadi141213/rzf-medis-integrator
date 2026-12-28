<?php
/**
 * FormEditCarePlanResume.php
 * Menampilkan form edit rencana perawatan yang terisi sesuai data terpilih (pasien dan kunjungan tidak dapat diubah, K8).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = carePlanResumeLoadForFragment('Update Care Plan');
?>
<input type="hidden" name="CarePlanId" value="<?= (int) $data['CarePlanId'] ?>">
<?php carePlanResumeRenderFormFields('edit', $data); ?>
<?php exit; ?>
