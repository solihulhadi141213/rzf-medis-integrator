<?php
/**
 * InfoBodySite.php
 * Rincian body site terpilih, ditampilkan dalam alert-success di bawah Select2 Lokasi Tubuh.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiHasAccess('Tambah Imunisasi') && !imunisasiHasAccess('Edit Imunisasi')) {
    exit('<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>');
}

// ---------- Ambil Data ----------
$id = imunisasiPostId('id_body_site');
$bodySite = null;
if ($id > 0) {
    try {
        $bodySite = imunisasiBodySite($id);
    } catch (Throwable $exception) {
        error_log('[Imunisasi body site info] ' . $exception->getMessage());
    }
}
if (!$bodySite) {
    exit('<div class="alert alert-danger mb-0"><small>Body site tidak ditemukan.</small></div>');
}
?>
<div class="alert alert-success mb-0 small">
    <div><b>Nama:</b> <?= imunisasiText($bodySite['body_site_name']) ?></div>
    <div><b>Display:</b> <?= imunisasiText($bodySite['body_site_display']) ?></div>
    <div><b>Kode:</b> <?= imunisasiText($bodySite['body_site_code']) ?></div>
    <div><b>System:</b> <?= imunisasiText($bodySite['body_site_system']) ?></div>
</div>
<?php exit; ?>
