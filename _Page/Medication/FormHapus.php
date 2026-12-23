<?php
/**
 * FormHapus.php
 * Menampilkan preview informasi obat/alkes dan redaksi konfirmasi hapus (soft atau hard).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = medicationLoadForFragment('Delete Medication');
$mode = medicationInput('mode') === 'hard' ? 'hard' : 'soft';
$message = $mode === 'hard'
    ? 'Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?'
    : 'Data yang dihapus pada mode ini hanya mengubah status data';

// Bila sudah terkirim ke SATUSEHAT, resource Medication ikut diperbarui menjadi inactive
$satusehatNote = '';
if (trim((string) ($data['satuSehatCode'] ?? '')) !== '') {
    $satusehatNote = $mode === 'hard'
        ? 'Resource Medication SATUSEHAT akan diperbarui menjadi inactive terlebih dahulu. Jika pembaruan gagal, data tidak dihapus.'
        : 'Resource Medication SATUSEHAT juga akan diperbarui menjadi inactive.';
}
?>
<input type="hidden" name="medicationId" value="<?= (int) $data['medicationId'] ?>">
<?php medicationRenderRows(medicationGeneralRows($data)); ?>
<?php if ($satusehatNote !== ''): ?>
    <div class="alert alert-warning mb-0 mt-3"><?= medicationEscape($satusehatNote) ?></div>
<?php endif; ?>
<div class="alert alert-danger mb-0 mt-3"><?= medicationEscape($message) ?></div>
<?php exit; ?>
