<?php
/**
 * FormEdit.php
 * Menampilkan form edit referensi pemeriksaan yang terisi sesuai data terpilih.
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = observationLoadForFragment('Update Observation Reference');
?>
<input type="hidden" name="observationReferenceId" value="<?= (int) $data['observationReferenceId'] ?>">
<?php observationRenderFormFields('edit', $data); ?>
<?php exit; ?>
