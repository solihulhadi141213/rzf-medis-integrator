<?php
/**
 * InfoReferensi.php
 * Rincian referensi imunisasi (vaksin) terpilih, ditampilkan dalam alert-success di bawah Select2 Jenis Vaksin.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiHasAccess('Tambah Imunisasi') && !imunisasiHasAccess('Edit Imunisasi')) {
    exit('<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>');
}

// ---------- Ambil Data ----------
$id = imunisasiPostId('id_imunisasi_referensi');
$reference = null;
if ($id > 0) {
    try {
        $reference = imunisasiReference($id);
    } catch (Throwable $exception) {
        error_log('[Imunisasi reference info] ' . $exception->getMessage());
    }
}
if (!$reference) {
    exit('<div class="alert alert-danger mb-0"><small>Referensi imunisasi tidak ditemukan.</small></div>');
}
$hasCode = trim((string) $reference['kode_cvx']) !== '' || trim((string) $reference['kode_kemenkes']) !== '';
?>
<div class="alert alert-success mb-0 small">
    <?php if ((int) $reference['status'] !== 1): ?>
        <div class="text-danger mb-1"><b>Referensi ini sudah dihapus (Deleted).</b></div>
    <?php endif; ?>
    <div><b>Nama Vaksin:</b> <?= imunisasiText($reference['nama_vaksin']) ?></div>
    <div><b>Kode CVX:</b> <?= imunisasiText($reference['kode_cvx']) ?></div>
    <div><b>Kode Kemenkes (KFA):</b> <?= imunisasiText($reference['kode_kemenkes']) ?></div>
    <div><b>Display:</b> <?= imunisasiText($reference['display_vaksin']) ?></div>
    <div><b>System:</b> <?= imunisasiText($reference['system_vaksin']) ?></div>
    <div><b>Target Penyakit:</b> <?= imunisasiText($reference['target_penyakit']) ?></div>
    <?php if (!$hasCode): ?>
        <div class="text-danger mt-1"><b>Kode CVX dan Kode KFA kosong; data belum layak dikirim ke SATUSEHAT.</b> Lengkapi melalui fitur Referensi Imunisasi.</div>
    <?php endif; ?>
</div>
<?php exit; ?>
