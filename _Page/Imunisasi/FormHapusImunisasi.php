<?php
/**
 * FormHapusImunisasi.php
 * Menampilkan ringkasan referensi vaksin dan imunisasi beserta konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = imunisasiLoadForFragment('Hapus Imunisasi');
$hasSatusehat = trim((string) ($data['id_immunization'] ?? '')) !== '';
?>
<input type="hidden" name="id_imunisasi" value="<?= (int) $data['id_imunisasi'] ?>">
<?php imunisasiRenderReference($data); ?>
<?php imunisasiRenderImmunization($data); ?>
<?php if ($hasSatusehat): ?>
<div class="alert alert-warning mb-0 mt-3">
    <small>
        Imunisasi ini sudah terkirim ke SATUSEHAT. Status resource Immunization
        <b><?= imunisasiEscape($data['id_immunization']) ?></b> akan diubah menjadi <code>entered-in-error</code> sebelum data lokal dihapus.
        Bila SATUSEHAT gagal diperbarui, penghapusan dibatalkan.
    </small>
</div>
<?php endif; ?>
<div class="alert alert-danger mb-0 mt-3">Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php exit; ?>
