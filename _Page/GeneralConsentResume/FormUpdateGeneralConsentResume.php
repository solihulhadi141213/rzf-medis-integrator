<?php
/**
 * FormUpdateGeneralConsentResume.php
 * Isi modal Lengkapi: detail dokumen dan kotak tanda tangan petugas/pihak pasien yang belum ditandatangani.
 * Hanya dapat dibuka selama pemberi pernyataan belum menandatangani.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = consentLoadForFragment('Update General Consent Resume');
if (trim((string) ($data['penandatangan_ttd'] ?? '')) !== '') {
    echo '<div class="alert alert-warning mb-0">Dokumen ini sudah ditandatangani pemberi pernyataan dan tidak dapat diubah lagi.</div>';
    exit;
}
?>
<input type="hidden" name="id_general_consent" value="<?= (int) $data['id_general_consent'] ?>">
<div class="gc-sign-state d-none"></div>
<?php
consentRenderInformation($data);
consentRenderSigners($data, true);
exit;
