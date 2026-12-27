<?php
/**
 * FormEditProcedureResume.php
 * Menampilkan form edit tindakan yang terisi sesuai data terpilih (pasien dan kunjungan tidak dapat diubah;
 * performer dikelola lewat modal Performer).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = procedureResumeLoadForFragment('Update Procedure');
?>
<input type="hidden" name="procedureId" value="<?= (int) $data['procedureId'] ?>">
<?php procedureResumeRenderFormFields('edit', $data); ?>
<?php exit; ?>
