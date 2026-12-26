<?php
/**
 * FormHapusConditionResume.php
 * Menampilkan preview diagnosis dan konfirmasi hapus permanen. Bila diagnosis masih dipakai fitur lain
 * (Episode Perawatan), daftar data terikat ditampilkan dan penghapusan tidak diizinkan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = conditionLoadForFragment('Delete Condition');
try {
    $episodes = conditionLinkedEpisodes((int) $data['diagnosisId']);
} catch (Throwable $exception) {
    error_log('[Condition Resume delete form] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Gagal memeriksa data yang terikat dengan diagnosis ini.</div>');
}
$hasSatusehat = trim((string) ($data['idCondition'] ?? '')) !== '';
?>
<div class="condition-resume-delete-state d-none" data-allowed="<?= $episodes ? '0' : '1' ?>"></div>
<?php if (!$episodes): ?>
<input type="hidden" name="diagnosisId" value="<?= (int) $data['diagnosisId'] ?>">
<?php endif; ?>
<?php conditionRenderSummary($data); ?>
<?php if ($episodes): ?>
<div class="alert alert-danger mb-0 mt-3">
    <small>Diagnosis ini tidak dapat dihapus karena masih dipakai oleh data berikut:</small>
    <ul class="mb-0 mt-1 small">
        <?php foreach ($episodes as $episode): ?>
            <li>
                Episode Perawatan <b><?= conditionEscape($episode['episodeOfCareCode']) ?></b>
                (<?= conditionEscape($episode['episodeOfCareTypeDisplay']) ?>, status <?= conditionEscape($episode['episodeOfCareStatus']) ?>,
                mulai <?= conditionEscape(($start = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $episode['episodeOfCareStart'])) ? $start->format('d/m/Y') : '-') ?>)
            </li>
        <?php endforeach; ?>
    </ul>
    <small class="d-block mt-1">Ubah atau hapus data tersebut terlebih dahulu.</small>
</div>
<?php else: ?>
    <?php if ($hasSatusehat): ?>
    <div class="alert alert-warning mb-0 mt-3">
        Diagnosis ini sudah terkirim ke SATUSEHAT. <i>Verification status</i> resource Condition
        <b><?= conditionEscape($data['idCondition']) ?></b> akan diubah menjadi <code>entered-in-error</code> sebelum data lokal dihapus.
        Bila SATUSEHAT gagal diperbarui, penghapusan dibatalkan.
    </div>
    <?php endif; ?>
<div class="alert alert-danger mb-0 mt-3">Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php endif; ?>
<?php exit; ?>
