<?php
/**
 * FormReferensiRange.php
 * Menampilkan preview referensi pemeriksaan dan daftar nilai rujukan (observation_reference_range),
 * dikelompokkan per kelompok usia dan gender.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = observationLoadForFragment('List Range Reference');
$id   = (int) $data['observationReferenceId'];
$canCreate = observationHasAccess('Create Range Reference');
$canUpdate = observationHasAccess('Update Range Reference');
$canDelete = observationHasAccess('Delete Range Reference');

try {
    $ages = observationGetAges($id);
    $stmt = $Conn->prepare(
        "SELECT r.*, a.ageCategory, a.ageMin, a.ageMax, a.ageUnit
         FROM observation_reference_range r
         LEFT JOIN observation_reference_age a ON a.observationReferenceAgeId = r.observationReferenceAgeId
         WHERE r.observationReferenceId = :id
         ORDER BY COALESCE(a.ageMin, 0) * CASE a.ageUnit WHEN 'Year' THEN 365 WHEN 'Month' THEN 30 ELSE 1 END ASC,
                  r.observationReferenceAgeId ASC, FIELD(r.groupGender, 'All', 'Male', 'Female'),
                  FIELD(r.rangeOperator, 'Less', 'Between', 'More'), COALESCE(r.minValue, r.maxValue) ASC"
    );
    $stmt->execute([':id' => $id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Observation range list] ' . $exception->getMessage());
    echo '<div class="alert alert-danger mb-0">Gagal memuat daftar nilai rujukan.</div>';
    exit;
}
$genders = observationGenders();
$unit = trim((string) ($data['unitName'] ?? ''));
$hasOptions = $canUpdate || $canDelete;
$columnCount = 6 + ($hasOptions ? 1 : 0);
?>
<?php observationRenderContext($data, $ages); ?>
<?php observationRenderSection('Informasi Pemeriksaan'); ?>
<?php observationRenderRows(observationGeneralRows($data)); ?>

<?php if ($data['InterpretationType'] !== 'Range'): ?>
    <div class="alert alert-warning mt-3 mb-0">Interpretasi referensi ini bukan Range, sehingga nilai rujukan tidak digunakan.</div>
<?php elseif ((int) $data['allowAge'] === 1 && !$ages): ?>
    <div class="alert alert-warning mt-3 mb-0">Kelas usia aktif. Tambahkan kelompok usia terlebih dahulu sebelum menambah nilai rujukan.</div>
<?php endif; ?>

<?php if ($canCreate && $data['InterpretationType'] === 'Range'): ?>
    <div class="mt-3 mb-2">
        <button type="button" class="btn btn-md btn-primary w-100 ref-range-add" data-observation-id="<?= $id ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Nilai Rujukan
        </button>
    </div>
<?php else: ?>
    <div class="mt-3"></div>
<?php endif; ?>
<div class="table-responsive">
    <table class="table table-sm table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th scope="col">Nilai</th>
                <th scope="col">Label</th>
                <th scope="col"><i>Display</i></th>
                <th scope="col">Kode</th>
                <th scope="col">Kesimpulan</th>
                <th scope="col" class="text-center">Normal</th>
                <?php if ($hasOptions): ?>
                    <th scope="col" class="text-center">Opsi</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!$items): ?>
                <tr>
                    <td colspan="<?= $columnCount ?>" class="text-center text-muted">Belum ada nilai rujukan.</td>
                </tr>
            <?php endif; ?>
            <?php $lastGroup = null; ?>
            <?php foreach ($items as $item): ?>
                <?php
                // Baris judul setiap pergantian kelompok usia + gender
                $ageText = $item['observationReferenceAgeId'] === null ? 'Semua Usia' : observationAgeLabel($item);
                $groupText = $ageText . ' • ' . ($genders[$item['groupGender']] ?? $item['groupGender']);
                $attributes = ' data-id="' . (int) $item['observationResultRangeId'] . '"'
                    . ' data-observation-id="' . $id . '"'
                    . ' data-age-id="' . observationEscape($item['observationReferenceAgeId']) . '"'
                    . ' data-gender="' . observationEscape($item['groupGender']) . '"'
                    . ' data-operator="' . observationEscape($item['rangeOperator']) . '"'
                    . ' data-min="' . observationEscape(observationFormatInputNumber($item['minValue'])) . '"'
                    . ' data-max="' . observationEscape(observationFormatInputNumber($item['maxValue'])) . '"'
                    . ' data-label="' . observationEscape($item['InterpertationLabel']) . '"'
                    . ' data-display="' . observationEscape($item['InterpertationDisplay']) . '"'
                    . ' data-code="' . observationEscape($item['InterpertationCode']) . '"'
                    . ' data-system="' . observationEscape($item['InterpertationSystem']) . '"'
                    . ' data-conclusion="' . observationEscape($item['InterpertationConclusion']) . '"'
                    . ' data-normal="' . (int) $item['normalResult'] . '"'
                    . ' data-range-text="' . observationEscape(observationRangeText($item, $unit)) . '"'
                    . ' data-group-text="' . observationEscape($groupText) . '"';
                ?>
                <?php if ($groupText !== $lastGroup): ?>
                    <tr class="table-light">
                        <td colspan="<?= $columnCount ?>" class="fw-semibold small"><?= observationEscape($groupText) ?></td>
                    </tr>
                    <?php $lastGroup = $groupText; ?>
                <?php endif; ?>
                <tr>
                    <td class="text-nowrap"><?= observationEscape(observationRangeText($item, $unit)) ?></td>
                    <td><?= observationTruncate($item['InterpertationLabel']) ?></td>
                    <td><?= observationTruncate($item['InterpertationDisplay']) ?></td>
                    <td><?= observationTruncate($item['InterpertationCode']) ?></td>
                    <td><?= observationTruncate($item['InterpertationConclusion']) ?></td>
                    <td class="text-center"><?= (int) $item['normalResult'] === 1 ? observationBadge('Normal', 'text-bg-success') : observationBadge('Tidak', 'text-bg-secondary') ?></td>
                    <?php if ($hasOptions): ?>
                        <td class="text-center">
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Opsi">
                                    <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php if ($canUpdate): ?>
                                        <li><button type="button" class="dropdown-item ref-range-edit"<?= $attributes ?>><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <li><button type="button" class="dropdown-item text-danger ref-range-delete"<?= $attributes ?>><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li>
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
