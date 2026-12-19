<?php
/**
 * FormHapus.php
 * Menampilkan detail jadwal yang akan dihapus beserta konfirmasi.
 */

require_once __DIR__ . '/Common.php';

if (!scheduleHasAccess('Delete Schedule')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['id_schedule'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? scheduleGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data jadwal tidak ditemukan.</div>';
    exit;
}
?>
<input type="hidden" name="id_schedule" value="<?= (int)$data['scheduleId'] ?>">

<?php scheduleRenderDetail($data); ?>

<div class="alert alert-warning mb-0 mt-3">
    Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?
</div>
