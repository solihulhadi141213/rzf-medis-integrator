<?php
/**
 * DetailKunjungan.php
 * Isi card "Informasi Kunjungan" pada section Detail Kunjungan:
 * detail kunjungan secara lengkap dan tabel performer (tenaga kesehatan yang terlibat).
 */

require_once __DIR__ . '/Common.php';

$data = encounterLoadForFragment('Detail Encounter');
$encounterId = (int)$data['encounterId'];
$canUpdate = encounterHasAccess('Update Encounter');

// ---------- Ambil performer ----------
try {
    $stmt = $Conn->prepare(
        'SELECT ep.encounterPerformerId, ep.performerType, ep.medicalPersonelId,
                mp.name, mp.medicalPersonelCategory, mp.medicalPersonelCode
         FROM encounter_performer AS ep
         INNER JOIN medical_personel AS mp ON mp.medicalPersonelId = ep.medicalPersonelId
         WHERE ep.encounterId = :id
         ORDER BY ep.encounterPerformerId ASC'
    );
    $stmt->execute([':id' => $encounterId]);
    $performers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Encounter performer] ' . $exception->getMessage());
    $performers = null;
}
$performerTypes = encounterPerformerTypes();

// ---------- Susun segmen; No.RM dan ID Encounter dapat diklik ----------
$sections = encounterDetailSections($data, true);
if (encounterHasAccess('List Patient')) {
    $sections['Informasi Pasien']['No.RM'] = [
        'html' => '<a href="#" class="encounter-patient-detail" data-patient-id="' . (int)$data['patientId'] . '">'
            . patientEscape($data['noMedicalRecord']) . '</a>',
    ];
}
if (($data['satuSehatCode'] ?? '') !== '' && encounterHasAccess('Search Encounter By satuSehatCode')) {
    $sections['Informasi Kunjungan']['ID Encounter'] = [
        'html' => '<a href="#" class="encounter-ihs-detail" data-id="' . $encounterId . '">'
            . patientEscape($data['satuSehatCode']) . '</a>',
    ];
}

// Metadata ditampilkan setelah tabel performer
$metadata = $sections['Metadata'];
unset($sections['Metadata']);

// DPJP kunjungan yang sudah terkirim ke SATUSEHAT tidak dapat dihapus maupun diubah perannya
$isSentToSatusehat = (string)($data['satuSehatCode'] ?? '') !== '';
?>
<div class="encounter-detail-full" data-id="<?= $encounterId ?>">
    <?php encounterRenderSections($sections); ?>
    <hr>
    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
        <h6 class="fw-bold mb-0">Tenaga Kesehatan (Performer)</h6>
        <?php if ($canUpdate): ?>
            <button type="button" class="btn btn-sm btn-outline-primary encounter-performer-add" data-encounter-id="<?= $encounterId ?>">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Performer
            </button>
        <?php endif; ?>
    </div>
    <?php if ($performers === null): ?>
        <div class="alert alert-danger mb-0">Gagal memuat data performer.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="text-center">No</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Nama</th>
                        <th scope="col">Kategori</th>
                        <th scope="col" class="text-center">Opsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$performers): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada tenaga kesehatan yang tercatat.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($performers as $index => $performer): ?>
                        <?php
                            $performerId = (int)$performer['encounterPerformerId'];
                            $personelText = $performer['name'] . ' - ' . $performer['medicalPersonelCategory'] . ' (' . $performer['medicalPersonelCode'] . ')';
                            $typeLabel = $performerTypes[$performer['performerType']] ?? $performer['performerType'];
                            $isLockedAttender = $isSentToSatusehat && $performer['performerType'] === 'ATND';
                        ?>
                        <tr>
                            <td class="text-center"><?= $index + 1 ?></td>
                            <td><?= patientEscape($typeLabel) ?></td>
                            <td><?= patientEscape($performer['name']) ?></td>
                            <td><?= patientEscape($performer['medicalPersonelCategory']) ?></td>
                            <td class="text-center">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-label="Opsi"><i class="bi bi-three-dots-vertical"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a href="#" class="dropdown-item encounter-performer-detail"
                                                data-id="<?= $performerId ?>"
                                                data-encounter-id="<?= $encounterId ?>">
                                                <i class="bi bi-eye me-1" aria-hidden="true"></i>Detail
                                            </a>
                                        </li>
                                        <?php if ($canUpdate): ?>
                                            <li>
                                                <a href="#" class="dropdown-item encounter-performer-edit"
                                                    data-id="<?= $performerId ?>"
                                                    data-encounter-id="<?= $encounterId ?>"
                                                    data-type="<?= patientEscape($performer['performerType']) ?>"
                                                    data-lock-type="<?= $isLockedAttender ? '1' : '0' ?>"
                                                    data-personel-id="<?= (int)$performer['medicalPersonelId'] ?>"
                                                    data-personel-text="<?= patientEscape($personelText) ?>">
                                                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit
                                                </a>
                                            </li>
                                            <li>
                                                <?php if ($isLockedAttender): ?>
                                                    <span class="dropdown-item disabled" title="DPJP tidak dapat dihapus karena kunjungan sudah terkirim ke SATUSEHAT">
                                                        <i class="bi bi-lock me-1" aria-hidden="true"></i>Hapus
                                                    </span>
                                                <?php else: ?>
                                                    <a href="#" class="dropdown-item text-danger encounter-performer-delete"
                                                        data-id="<?= $performerId ?>"
                                                        data-encounter-id="<?= $encounterId ?>"
                                                        data-type-label="<?= patientEscape($typeLabel) ?>"
                                                        data-name="<?= patientEscape($performer['name']) ?>">
                                                        <i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus
                                                    </a>
                                                <?php endif; ?>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($isSentToSatusehat && $canUpdate): ?>
            <small class="form-text text-muted">Kunjungan sudah terkirim ke SATUSEHAT: DPJP tidak dapat dihapus, dan perubahan DPJP langsung diperbarui ke SATUSEHAT.</small>
        <?php endif; ?>
    <?php endif; ?>
    <hr>
    <?php encounterRenderSections(['Metadata' => $metadata]); ?>
</div>
