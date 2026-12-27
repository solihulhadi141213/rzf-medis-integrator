<?php
/**
 * FormHapusEpisodeOfCareResume.php
 * Menampilkan ringkasan referensi EOC dan EOC beserta konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = eocResumeLoadForFragment('Delete Episode Of Care');
$hasSatusehat = trim((string) ($data['satuSehatCode'] ?? '')) !== '';
?>
<input type="hidden" name="episodeOfCareId" value="<?= (int) $data['episodeOfCareId'] ?>">
<?php eocResumeRenderReference($data); ?>
<?php eocResumeRenderEpisode($data); ?>
<?php if ((int) $data['linkedCount'] > 0): ?>
<div class="alert alert-info mb-0 mt-3">
    <small><?= (int) $data['linkedCount'] ?> kunjungan yang terikat akan dilepas dari episode of care ini (data kunjungan tidak dihapus).</small>
</div>
<?php endif; ?>
<?php if ($hasSatusehat): ?>
<div class="alert alert-warning mb-0 mt-3">
    <small>
        Episode of care ini sudah terkirim ke SATUSEHAT. Status resource EpisodeOfCare
        <b><?= eocResumeEscape($data['satuSehatCode']) ?></b> akan diubah menjadi <code>entered-in-error</code> sebelum data lokal dihapus.
        Bila SATUSEHAT gagal diperbarui, penghapusan dibatalkan.
    </small>
</div>
<?php endif; ?>
<div class="alert alert-danger mb-0 mt-3">Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php exit; ?>
