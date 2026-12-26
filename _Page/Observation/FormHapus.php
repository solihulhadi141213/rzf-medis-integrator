<?php
/**
 * FormHapus.php
 * Menampilkan preview referensi pemeriksaan dan konfirmasi hapus.
 * Status Active => soft delete; status Deleted => hapus permanen (hasil pemeriksaan pasien yang memakai referensi ini ikut terhapus).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = observationLoadForFragment('Delete Observation Reference');
$isActive    = (int) $data['status'] === 1;
$mode        = $isActive ? 'soft' : 'hard';
$resultCount = (int) $data['resultCount'];
$childCount  = (int) $data['ageCount'] + (int) $data['codedCount'] + (int) $data['rangeCount'];
$blocked     = false;
$sentCount   = 0;
if (!$isActive && $resultCount > 0) {
    // Hasil yang sudah terkirim ke SATUSEHAT tidak ikut diperbarui statusnya saat terhapus lewat CASCADE
    $sentStmt = $Conn->prepare("SELECT COUNT(*) FROM observation_result WHERE observationReferenceId = :id AND COALESCE(satuSehatCode, '') <> ''");
    $sentStmt->execute([':id' => (int) $data['observationReferenceId']]);
    $sentCount = (int) $sentStmt->fetchColumn();
}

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
<?php else: ?>
    <?php if ($resultCount > 0): ?>
        <div class="alert alert-warning mb-0 mt-3"><b><?= observationEscape(number_format($resultCount, 0, ',', '.')) ?> hasil pemeriksaan pasien</b> yang memakai referensi ini ikut terhapus permanen.<?php if ($sentCount > 0): ?> Sebanyak <?= observationEscape(number_format($sentCount, 0, ',', '.')) ?> di antaranya sudah memiliki ID Observation; status resource-nya di SATUSEHAT tidak ikut diperbarui.<?php endif; ?></div>
    <?php endif; ?>
    <?php if ($childCount > 0): ?>
        <div class="alert alert-warning mb-0 mt-3"><?= observationEscape($childCount) ?> record kelompok usia, coded, dan range milik referensi ini ikut terhapus.</div>
    <?php endif; ?>
    <div class="alert alert-danger mb-0 mt-3">Data yang sudah dihapus permanen tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php endif; ?>
<?php exit; ?>
