<?php
/**
 * DetailGeneralConsentResume.php
 * Isi modal detail dokumen General Consent beserta tanda tangan (untuk dilihat dan dicetak).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = consentLoadForFragment('Detail General Consent Resume');
?>
<div class="gc-detail-state d-none" data-id="<?= (int) $data['id_general_consent'] ?>"></div>
<?php
consentRenderInformation($data);
consentRenderSigners($data, false);
exit;
