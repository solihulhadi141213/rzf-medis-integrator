<?php
/**
 * FormEditImunisasiReference.php
 * Fragmen form edit referensi imunisasi. Data berstatus Deleted tetap dapat diedit.
 * Bila referensi sudah dipakai data imunisasi pasien, tampil peringatan bahwa mengganti
 * Nama Vaksin ikut memperbarui riwayat imunisasi pasien (ON UPDATE CASCADE, K6).
 */

require_once __DIR__ . '/FormFields.php';

$data = imunisasiReferenceLoadForFragment('Edit Imunisasi Reference');
$id = (int) $data['id_imunisasi_referensi'];

try {
    $usage = imunisasiReferenceUsageCount($id, (string) $data['nama_vaksin']);
} catch (Throwable $exception) {
    error_log('[ImunisasiReference edit form] ' . $exception->getMessage());
    $usage = 0;
}
?>
<input type="hidden" name="id_imunisasi_referensi" value="<?= $id ?>">
<?php if ((int) $data['status'] !== 1): ?>
    <div class="alert alert-secondary mb-3">
        <small>Data ini berstatus <b>Deleted</b>. Perubahan tidak mengubah status; gunakan opsi <b>Pulihkan</b> untuk mengaktifkannya kembali.</small>
    </div>
<?php endif; ?>
<?php if ($usage > 0): ?>
    <div class="alert alert-warning mb-3">
        <small>
            Referensi ini sudah dipakai pada <b><?= $usage ?></b> data imunisasi pasien.
            Mengganti <b>Nama Vaksin</b> akan ikut memperbarui nama vaksin pada riwayat imunisasi pasien tersebut.
        </small>
    </div>
<?php endif; ?>
<?php imunisasiReferenceRenderFormFields('edit', $data); ?>
