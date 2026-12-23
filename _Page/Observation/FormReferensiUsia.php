<?php
/**
 * FormReferensiUsia.php
 * Menampilkan preview referensi pemeriksaan dan daftar kelompok usia (observation_reference_age).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = observationLoadForFragment('List Age Group Reference');
$id   = (int) $data['observationReferenceId'];
$canCreate = observationHasAccess('Create Age Group Reference');
$canUpdate = observationHasAccess('Update Age Group Reference');
$canDelete = observationHasAccess('Delete Age Group Reference');

try {
    $ages = observationGetAges($id);
    // Jumlah coded/range yang terikat pada setiap kelompok usia (ikut terhapus bila kelompok dihapus)
    $linked = $Conn->prepare(
        'SELECT a.observationReferenceAgeId,
                (SELECT COUNT(*) FROM observation_reference_coded c WHERE c.observationReferenceAgeId = a.observationReferenceAgeId)
              + (SELECT COUNT(*) FROM observation_reference_range r WHERE r.observationReferenceAgeId = a.observationReferenceAgeId) AS linkedCount
         FROM observation_reference_age a WHERE a.observationReferenceId = :id'
    );
    $linked->execute([':id' => $id]);
    $linkedCounts = $linked->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Throwable $exception) {
    error_log('[Observation age list] ' . $exception->getMessage());
    echo '<div class="alert alert-danger mb-0">Gagal memuat daftar kelompok usia.</div>';
    exit;
}
$units = observationAgeUnits();
$hasOptions = $canUpdate || $canDelete;
?>
<?php observationRenderContext($data, $ages); ?>
<?php observationRenderSection('Informasi Pemeriksaan'); ?>
<?php observationRenderRows(observationGeneralRows($data)); ?>

<?php if ((int) $data['allowAge'] !== 1): ?>
    <div class="alert alert-warning mt-3 mb-0">Kelas usia pada referensi ini tidak aktif. Aktifkan melalui form edit agar kelompok usia dapat digunakan.</div>
<?php endif; ?>

<?php if ($canCreate): ?>
    <div class="mt-3 mb-2">
        <button type="button" class="btn btn-md btn-primary w-100 ref-usia-add" data-observation-id="<?= $id ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Kelompok Usia
        </button>
    </div>
<?php else: ?>
    <div class="mt-3"></div>
<?php endif; ?>
<div class="table-responsive">
    <table class="table table-sm table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th scope="col" class="text-center">No</th>
                <th scope="col">Kategori Usia</th>
                <th scope="col" class="text-end">Usia Min</th>
                <th scope="col" class="text-end">Usia Maks</th>
                <th scope="col">Satuan</th>
                <?php if ($hasOptions): ?>
                    <th scope="col" class="text-center">Opsi</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!$ages): ?>
                <tr>
                    <td colspan="<?= $hasOptions ? 6 : 5 ?>" class="text-center text-muted">Belum ada kelompok usia.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($ages as $index => $age): ?>
                <?php
                $ageId = (int) $age['observationReferenceAgeId'];
                $attributes = ' data-id="' . $ageId . '"'
                    . ' data-observation-id="' . $id . '"'
                    . ' data-category="' . observationEscape($age['ageCategory']) . '"'
                    . ' data-min="' . observationEscape($age['ageMin']) . '"'
                    . ' data-max="' . observationEscape($age['ageMax']) . '"'
                    . ' data-unit="' . observationEscape($age['ageUnit']) . '"'
                    . ' data-label="' . observationEscape(observationAgeLabel($age)) . '"'
                    . ' data-linked="' . (int) ($linkedCounts[$ageId] ?? 0) . '"';
                ?>
                <tr>
                    <td class="text-center"><?= $index + 1 ?></td>
                    <td><?= observationEscape($age['ageCategory']) ?></td>
                    <td class="text-end"><?= observationEscape($age['ageMin'] ?? '-') ?></td>
                    <td class="text-end"><?= observationEscape($age['ageMax'] ?? '-') ?></td>
                    <td><?= observationEscape($units[$age['ageUnit']] ?? $age['ageUnit']) ?></td>
                    <?php if ($hasOptions): ?>
                        <td class="text-center">
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Opsi">
                                    <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php if ($canUpdate): ?>
                                        <li><button type="button" class="dropdown-item ref-usia-edit"<?= $attributes ?>><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <li><button type="button" class="dropdown-item text-danger ref-usia-delete"<?= $attributes ?>><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li>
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
