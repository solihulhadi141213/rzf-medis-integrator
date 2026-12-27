<?php
/**
 * ListPerformer.php
 * Isi modal Performer: ringkasan pasien, kunjungan, dan tindakan, tombol tambah performer, dan list group
 * performer beserta dropdown opsi (Edit/Hapus) sesuai izin.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = procedureResumeLoadForFragment('Detail Procedure');
try {
    $performers = procedureResumePerformers((int) $data['procedureId']);
} catch (Throwable $exception) {
    error_log('[Procedure Resume performer list] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Gagal memuat daftar performer.</div>');
}
$canAdd = procedureResumeHasAccess('Add Performer');
$canEdit = procedureResumeHasAccess('Update Performer');
$canDelete = procedureResumeHasAccess('Delete Performer');
$id = (int) $data['procedureId'];
?>
<?php
procedureResumeRenderRows([
    'No.RM'             => procedureResumeText($data['noMedicalRecord']),
    'Nama Pasien'       => procedureResumeText($data['patientName']),
    'Tanggal Kunjungan' => procedureResumeEscape(procedureResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    'Tindakan'          => procedureResumeText($data['procedureName']),
    'Mulai'             => procedureResumeEscape(procedureResumeFormatDate($data['procedureStart'])),
    'Selesai'           => procedureResumeEscape(procedureResumeFormatDate($data['procedureEnd'])),
]);
?>
<?php if (trim((string) ($data['satusehatCode'] ?? '')) !== ''): ?>
    <div class="alert alert-info mb-2 mt-2">
        <small>Tindakan ini sudah terkirim ke SATUSEHAT. Perubahan performer baru tercermin di SATUSEHAT setelah tindakan dikirim ulang melalui menu Edit (centang "Perbarui data pada resource Procedure SATUSEHAT").</small>
    </div>
<?php endif; ?>
<?php if ($canAdd): ?>
    <button type="button" class="btn btn-md btn-primary w-100 my-2 procedure-resume-performer-add" data-id="<?= $id ?>">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Performer
    </button>
<?php endif; ?>
<?php if (!$performers): ?>
    <p class="text-muted small mb-0 mt-2">Belum ada performer pada tindakan ini.</p>
<?php else: ?>
    <ul class="list-group mt-2">
        <?php foreach ($performers as $performer): ?>
            <?php $performerId = (int) $performer['procedurePerformerId']; ?>
            <li class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="text-break">
                        <span class="badge text-bg-<?= $performer['performerType'] === 'Primary' ? 'primary' : 'secondary' ?> mb-1"><?= procedureResumeEscape(procedureResumeLabel(procedureResumePerformerTypes(), $performer['performerType'])) ?></span>
                        <div class="fw-semibold">
                            <?= procedureResumeText($performer['performerName']) ?>
                            <?php if (empty($performer['medicalPersonelId'])): ?>
                                <small class="text-muted fw-normal">(data tenaga medis sudah dihapus)</small>
                            <?php elseif ((int) ($performer['personelStatus'] ?? 1) === 0): ?>
                                <span class="badge text-bg-danger">Dihapus</span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted d-block">NIK: <?= procedureResumeText($performer['performerNik']) ?> · ID Practitioner: <?= procedureResumeText($performer['id_practitioner']) ?></small>
                        <?php if (trim((string) ($performer['performerNote'] ?? '')) !== ''): ?>
                            <small class="d-block mt-1"><?= nl2br(procedureResumeText($performer['performerNote'])) ?></small>
                        <?php endif; ?>
                    </div>
                    <?php if ($canEdit || $canDelete): ?>
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi performer"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if ($canEdit): ?>
                                    <li><button type="button" class="dropdown-item procedure-resume-performer-edit" data-id="<?= $id ?>" data-performer-id="<?= $performerId ?>"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <li><button type="button" class="dropdown-item text-danger procedure-resume-performer-delete" data-id="<?= $id ?>" data-performer-id="<?= $performerId ?>"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus</button></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php exit; ?>
