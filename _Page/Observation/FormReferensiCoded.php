<?php
/**
 * FormReferensiCoded.php
 * Menampilkan preview referensi pemeriksaan dan daftar nilai coded (observation_reference_coded).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = observationLoadForFragment('List Coded Reference');
$id   = (int) $data['observationReferenceId'];
$canCreate = observationHasAccess('Create Coded Reference');
$canUpdate = observationHasAccess('Update Coded Reference');
$canDelete = observationHasAccess('Delete Coded Reference');

try {
    $ages = observationGetAges($id);
    $stmt = $Conn->prepare(
        "SELECT c.*, a.ageCategory, a.ageMin, a.ageMax, a.ageUnit
         FROM observation_reference_coded c
         LEFT JOIN observation_reference_age a ON a.observationReferenceAgeId = c.observationReferenceAgeId
         WHERE c.observationReferenceId = :id
         ORDER BY COALESCE(a.ageMin, 0) * CASE a.ageUnit WHEN 'Year' THEN 365 WHEN 'Month' THEN 30 ELSE 1 END ASC,
                  FIELD(c.groupGender, 'All', 'Male', 'Female'), c.observationReferenceCodedId ASC"
    );
    $stmt->execute([':id' => $id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Observation coded list] ' . $exception->getMessage());
    echo '<div class="alert alert-danger mb-0">Gagal memuat daftar nilai coded.</div>';
    exit;
}
$genders = observationGenders();
$hasOptions = $canUpdate || $canDelete;
$columnCount = 7 + ($hasOptions ? 1 : 0);
?>
<?php observationRenderContext($data, $ages); ?>
<?php observationRenderSection('Informasi Pemeriksaan'); ?>
<?php observationRenderRows(observationGeneralRows($data)); ?>

<?php if ($data['InterpretationType'] !== 'Coded'): ?>
    <div class="alert alert-warning mt-3 mb-0">Interpretasi referensi ini bukan Coded, sehingga nilai coded tidak digunakan.</div>
<?php elseif ((int) $data['allowAge'] === 1 && !$ages): ?>
    <div class="alert alert-warning mt-3 mb-0">Kelas usia aktif. Tambahkan kelompok usia terlebih dahulu sebelum menambah nilai coded.</div>
<?php endif; ?>

<?php if ($canCreate && $data['InterpretationType'] === 'Coded'): ?>
    <div class="mt-3 mb-2">
        <button type="button" class="btn btn-md btn-primary w-100 ref-coded-add" data-observation-id="<?= $id ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Nilai Coded
        </button>
    </div>
<?php else: ?>
    <div class="mt-3"></div>
<?php endif; ?>
<div class="table-responsive">
    <table class="table table-sm table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th scope="col">Kelompok Usia</th>
                <th scope="col">Gender</th>
                <th scope="col">Nilai</th>
                <th scope="col">Label</th>
                <th scope="col"><i>Display</i></th>
                <th scope="col">Kode</th>
                <th scope="col" class="text-center">Normal</th>
                <?php if ($hasOptions): ?>
                    <th scope="col" class="text-center">Opsi</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!$items): ?>
                <tr>
                    <td colspan="<?= $columnCount ?>" class="text-center text-muted">Belum ada nilai coded.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($items as $item): ?>
                <?php
                $ageText = $item['observationReferenceAgeId'] === null ? 'Semua Usia' : observationAgeLabel($item);
                $attributes = ' data-id="' . (int) $item['observationReferenceCodedId'] . '"'
                    . ' data-observation-id="' . $id . '"'
                    . ' data-age-id="' . observationEscape($item['observationReferenceAgeId']) . '"'
                    . ' data-gender="' . observationEscape($item['groupGender']) . '"'
                    . ' data-value="' . observationEscape($item['valueResult']) . '"'
                    . ' data-label="' . observationEscape($item['labelResult']) . '"'
                    . ' data-display="' . observationEscape($item['displayResult']) . '"'
                    . ' data-code="' . observationEscape($item['codeResult']) . '"'
                    . ' data-system="' . observationEscape($item['systemResult']) . '"'
                    . ' data-normal="' . (int) $item['normalResult'] . '"'
                    . ' data-age-text="' . observationEscape($ageText) . '"';
                ?>
                <tr>
                    <td><?= observationEscape($ageText) ?></td>
                    <td><?= observationEscape($genders[$item['groupGender']] ?? $item['groupGender']) ?></td>
                    <td><?= observationTruncate($item['valueResult']) ?></td>
                    <td><?= observationTruncate($item['labelResult']) ?></td>
                    <td><?= observationTruncate($item['displayResult']) ?></td>
                    <td><?= observationTruncate($item['codeResult']) ?></td>
                    <td class="text-center"><?= (int) $item['normalResult'] === 1 ? observationBadge('Normal', 'text-bg-success') : observationBadge('Tidak', 'text-bg-secondary') ?></td>
                    <?php if ($hasOptions): ?>
                        <td class="text-center">
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Opsi">
                                    <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php if ($canUpdate): ?>
                                        <li><button type="button" class="dropdown-item ref-coded-edit"<?= $attributes ?>><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <li><button type="button" class="dropdown-item text-danger ref-coded-delete"<?= $attributes ?>><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php exit; ?>
