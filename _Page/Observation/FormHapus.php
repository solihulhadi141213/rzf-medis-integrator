<?php
/**
 * FormHapus.php
 * Menampilkan preview referensi pemeriksaan dan konfirmasi hapus.
 * Status Active => soft delete; status Deleted => hapus permanen (ditolak bila dipakai hasil pasien).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = observationLoadForFragment('Delete Observation Reference');
$isActive    = (int) $data['status'] === 1;
$mode        = $isActive ? 'soft' : 'hard';
$resultCount = (int) $data['resultCount'];
$childCount  = (int) $data['ageCount'] + (int) $data['codedCount'] + (int) $data['rangeCount'];
$blocked     = !$isActive && $resultCount > 0;

$rows = observationGeneralRows($data);
$rows['Kelompok Usia / Coded / Range'] = observationEscape((int) $data['ageCount'] . ' / ' . (int) $data['codedCount'] . ' / ' . (int) $data['rangeCount']);
$rows['Dipakai Hasil Pasien'] = observationEscape(number_format($resultCount, 0, ',', '.') . ' hasil');
?>
<input type="hidden" name="observationReferenceId" value="<?= (int) $data['observationReferenceId'] ?>">
<input type="hidden" name="mode" value="<?= $mode ?>">
<div class="observation-delete-state d-none" data-mode="<?= $mode ?>" data-blocked="<?= $blocked ? '1' : '0' ?>"></div>
<?php observationRenderRows($rows); ?>
<?php if ($isActive): ?>
    <div class="alert alert-danger mb-0 mt-3">Data yang dihapus pada mode ini hanya mengubah status menjadi <b>Deleted</b>. Data dapat dipulihkan melalui form edit. Apakah anda yakin akan menghapus data ini?</div>
<?php elseif ($blocked): ?>
    <div class="alert alert-warning mb-0 mt-3">Referensi ini dipakai oleh <?= observationEscape(number_format($resultCount, 0, ',', '.')) ?> hasil pemeriksaan pasien, sehingga tidak dapat dihapus permanen. Hapus permanen akan ikut menghapus hasil pemeriksaan pasien tersebut.</div>
<?php else: ?>
    <?php if ($childCount > 0): ?>
        <div class="alert alert-warning mb-0 mt-3"><?= observationEscape($childCount) ?> record kelompok usia, coded, dan range milik referensi ini ikut terhapus.</div>
    <?php endif; ?>
    <div class="alert alert-danger mb-0 mt-3">Data yang sudah dihapus permanen tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php endif; ?>
<?php exit; ?>
