<?php
/**
 * FormEdit.php
 * Menampilkan form edit obat/alkes yang terisi sesuai data terpilih.
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = medicationLoadForFragment('Update Medication');
?>
<input type="hidden" name="medicationId" value="<?= (int) $data['medicationId'] ?>">
<?php medicationRenderFormFields('edit', $data); ?>
<?php exit; ?>
