<?php
/**
 * FormEdit.php
 * Menampilkan form edit data alergi yang terisi sesuai data terpilih.
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = allergyLoadForFragment('Update Allergy');
?>
<input type="hidden" name="allergyId" value="<?= (int) $data['allergyId'] ?>">
<?php allergyRenderFormFields('edit', $data); ?>
<?php exit; ?>
