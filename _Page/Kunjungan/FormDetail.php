<?php
/**
 * FormDetail.php
 * Isi modal detail kunjungan (ringkas): Informasi Pasien, Informasi Kunjungan, dan Metadata.
 */

require_once __DIR__ . '/Common.php';

$data = encounterLoadForFragment('Detail Encounter');
?>
<div class="encounter-detail-summary" data-id="<?= (int)$data['encounterId'] ?>">
    <?php encounterRenderSections(encounterDetailSections($data)); ?>
</div>
