<?php
/**
 * FormEditEpisodeOfCareResume.php
 * Menampilkan form edit episode of care yang terisi sesuai data terpilih (pasien dan kunjungan awal tidak dapat diubah, K10).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = eocResumeLoadForFragment('Update Episode Of Care');
?>
<input type="hidden" name="episodeOfCareId" value="<?= (int) $data['episodeOfCareId'] ?>">
<?php eocResumeRenderFormFields('edit', $data); ?>
<?php exit; ?>
