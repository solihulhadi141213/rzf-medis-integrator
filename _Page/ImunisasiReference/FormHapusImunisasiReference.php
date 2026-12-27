<?php
/**
 * FormHapusImunisasiReference.php
 * Fragmen konfirmasi untuk Hapus (Soft), Hapus (Hard), dan Pulihkan.
 * Mode soft/hard memakai izin Hapus Imunisasi Reference (K1); pulihkan memakai izin Edit (K2).
 * Hapus (Hard) ditandai tidak dapat diproses (data-ready="0") bila referensi sudah dipakai (K7).
 */

require_once __DIR__ . '/Common.php';

$mode = imunisasiReferenceInput('mode');
if (!in_array($mode, ['soft', 'hard', 'restore'], true)) {
    http_response_code(422);
    echo '<div class="alert alert-danger mb-0"><small>Mode tidak valid.</small></div>';
    exit;
}

$data = imunisasiReferenceLoadForFragment($mode === 'restore' ? 'Edit Imunisasi Reference' : 'Hapus Imunisasi Reference');
$id = (int) $data['id_imunisasi_referensi'];
$isActive = (int) $data['status'] === 1;

try {
    $usage = imunisasiReferenceUsageCount($id, (string) $data['nama_vaksin']);
} catch (Throwable $exception) {
    error_log('[ImunisasiReference delete form] ' . $exception->getMessage());
    http_response_code(500);
    echo '<div class="alert alert-danger mb-0"><small>Pemakaian referensi tidak dapat diperiksa.</small></div>';
    exit;
}

// ---------- Tentukan apakah aksi dapat diproses ----------
$ready = true;
if ($mode === 'soft' && !$isActive) {
    $ready = false;
    $message = '<div class="alert alert-secondary mb-0"><small>Data ini sudah berstatus <b>Deleted</b>.</small></div>';
} elseif ($mode === 'restore' && $isActive) {
    $ready = false;
    $message = '<div class="alert alert-secondary mb-0"><small>Data ini sudah berstatus <b>Active</b>.</small></div>';
} elseif ($mode === 'hard' && $usage > 0) {
    $ready = false;
    $message = '<div class="alert alert-danger mb-0"><small>Referensi ini sudah dipakai pada <b>' . $usage . '</b> data imunisasi pasien sehingga tidak dapat dihapus permanen. Gunakan <b>Hapus (Soft)</b> untuk menonaktifkannya.</small></div>';
} elseif ($mode === 'soft') {
    $message = '<div class="alert alert-warning mb-0"><small>Data yang anda hapus dengan mode ini dapat dikembalikan lagi.<br>Apakah anda yakin akan menghapus data tersebut?</small></div>';
} elseif ($mode === 'hard') {
    $message = '<div class="alert alert-danger mb-0"><small>Data yang anda hapus dengan mode ini tidak dapat dikembalikan lagi.<br>Apakah anda yakin akan menghapus data tersebut?</small></div>';
} else {
    $message = '<div class="alert alert-info mb-0"><small>Data akan dikembalikan ke status <b>Active</b> dan dapat dipilih kembali.<br>Apakah anda yakin akan memulihkan data tersebut?</small></div>';
}
?>
<div class="imunisasi-reference-action-state" data-ready="<?= $ready ? '1' : '0' ?>" data-mode="<?= imunisasiReferenceEscape($mode) ?>">
    <input type="hidden" name="id_imunisasi_referensi" value="<?= $id ?>">
    <input type="hidden" name="mode" value="<?= imunisasiReferenceEscape($mode) ?>">
    <?php imunisasiReferenceRenderSummary($data); ?>
    <?php
    imunisasiReferenceRenderSection('Informasi Status');
    imunisasiReferenceRenderRows([
        'Status'    => imunisasiReferenceStatusBadge($data['status']),
        'Pemakaian' => imunisasiReferenceEscape($usage . ' data imunisasi pasien'),
    ]);
    ?>
    <div class="mt-3"><?= $message ?></div>
</div>
