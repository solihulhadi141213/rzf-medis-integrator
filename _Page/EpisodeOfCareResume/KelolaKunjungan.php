<?php
/**
 * KelolaKunjungan.php
 * Isi modal Kelola Kunjungan: daftar kunjungan yang terikat pada episode of care, form tambah kunjungan
 * (Select2), serta tombol Detail dan Lepas per kunjungan. Kunjungan awal tidak dapat dilepas.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = eocResumeLoadForFragment('Update Episode Of Care');
$episodeOfCareId = (int) $data['episodeOfCareId'];
$baseEncounterId = (int) $data['encounterId'];
$canEncounter = eocResumeHasAccess('Detail Encounter');
$isClosed = in_array((string) $data['episodeOfCareStatus'], eocResumeClosedStatuses(), true);
try {
    $encounters = eocResumeLinkedEncounters($episodeOfCareId, $baseEncounterId);
} catch (Throwable $exception) {
    error_log('[EOC Resume linked encounters] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0"><small>Daftar kunjungan tidak dapat dimuat.</small></div>');
}
?>
<div class="eoc-resume-visits" data-id="<?= $episodeOfCareId ?>" data-csrf="<?= eocResumeEscape(eocResumeCsrfToken()) ?>">
    <?php eocResumeRenderSection('Informasi Episode Of Care'); ?>
    <?php eocResumeRenderRows([
        'Pasien'          => eocResumeText($data['noMedicalRecord'] . ' - ' . $data['patientName']),
        'Episode Of Care' => eocResumeText($data['referenceName']),
        'Periode'         => eocResumeEscape(eocResumePeriodLabel($data['episodeOfCareStart'], $data['episodeOfCareEnd'])),
        'Status'          => eocResumeStatusBadge($data['episodeOfCareStatus']),
    ]); ?>

    <?php eocResumeRenderSection('Kunjungan Terikat (' . count($encounters) . ')'); ?>
    <ul class="list-group mb-3">
        <?php foreach ($encounters as $encounter): ?>
            <?php $isBase = (int) $encounter['encounterId'] === $baseEncounterId; ?>
            <li class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                    <div>
                        <div class="fw-semibold">
                            <?= eocResumeText($encounter['EncounterCode']) ?>
                            <?php if ($isBase): ?><span class="badge text-bg-primary ms-1">Kunjungan Awal</span><?php endif; ?>
                        </div>
                        <small class="text-muted d-block"><?= eocResumeEscape(eocResumeEncounterLabel($encounter['registrationDatetime'], $encounter['destination'])) ?> &middot; <?= eocResumeText($encounter['status']) ?></small>
                        <?php if (trim((string) ($encounter['satuSehatCode'] ?? '')) !== ''): ?>
                            <small class="text-success d-block">ID Encounter: <?= eocResumeEscape($encounter['satuSehatCode']) ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex gap-1 eoc-resume-visit-actions">
                        <?php if ($canEncounter): ?>
                            <button type="button" class="btn btn-sm btn-outline-primary modal_detail_kunjungan" data-encounter-id="<?= (int) $encounter['encounterId'] ?>">
                                <i class="bi bi-eye me-1" aria-hidden="true"></i>Detail
                            </button>
                        <?php endif; ?>
                        <?php if (!$isBase): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger eoc-resume-unlink">
                                <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Hapus
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!$isBase): ?>
                    <!-- Konfirmasi lepas (tampil setelah tombol Hapus diklik) -->
                    <div class="eoc-resume-unlink-confirm d-none mt-2">
                        <div class="alert alert-warning mb-0 py-2 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <small>Lepaskan kunjungan ini dari episode of care? Data kunjungan tidak dihapus.</small>
                            <span class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-danger eoc-resume-unlink-yes" data-encounter-id="<?= (int) $encounter['encounterId'] ?>">Ya, Lepas</button>
                                <button type="button" class="btn btn-sm btn-light eoc-resume-unlink-cancel">Batal</button>
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php eocResumeRenderSection('Tambah Kunjungan'); ?>
    <?php if ($isClosed): ?>
        <div class="alert alert-info mb-0"><small>Episode of care berstatus dibatalkan atau salah input tidak dapat ditambah kunjungan.</small></div>
    <?php else: ?>
        <label class="form-label" for="link_encounterId">Kunjungan</label>
        <!-- Select2 dan tombol Tambahkan dalam satu input group (tinggi sama) -->
        <div class="input-group flex-nowrap eoc-resume-link-group">
            <div class="eoc-resume-select2">
                <select class="form-select eoc-resume-select-link" id="link_encounterId"></select>
            </div>
            <button type="button" class="btn btn-primary eoc-resume-link-submit">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambahkan
            </button>
        </div>
        <small class="form-text text-muted d-block mt-1">Hanya kunjungan pasien yang sama, belum terikat episode of care, dan tanggalnya dalam periode <?= eocResumeEscape(eocResumePeriodLabel($data['episodeOfCareStart'], $data['episodeOfCareEnd'])) ?>.</small>
    <?php endif; ?>
    <div class="eoc-resume-visit-notice mt-3"></div>
</div>
<?php exit; ?>
