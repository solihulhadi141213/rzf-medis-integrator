<?php
/**
 * FormEditImunisasi.php
 * Menampilkan form edit imunisasi yang terisi sesuai data terpilih (pasien dan kunjungan tidak dapat diubah).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = imunisasiLoadForFragment('Edit Imunisasi');
?>
<input type="hidden" name="id_imunisasi" value="<?= (int) $data['id_imunisasi'] ?>">
<?php imunisasiRenderFormFields('edit', $data); ?>
<?php exit; ?>
