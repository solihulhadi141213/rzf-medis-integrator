<?php
/**
 * FormMultiSatuan.php
 * Menampilkan preview informasi umum obat/alkes dan daftar satuan dari tabel medication_multi_form.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = medicationLoadForFragment('Detail Medication');
$id   = (int) $data['medicationId'];
$canUpdate = medicationHasAccess('Update Medication');

try {
    $stmt = $Conn->prepare(
        'SELECT medicationMultiFormId, medicationFormName, medicationFormCode, medicationFormDisplay, medicationFormSystem, conversionFactor
         FROM medication_multi_form WHERE medicationId = :id ORDER BY medicationMultiFormId ASC'
    );
    $stmt->execute([':id' => $id]);
    $forms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Medication multi form list] ' . $exception->getMessage());
    echo '<div class="alert alert-danger mb-0">Gagal memuat daftar satuan.</div>';
    exit;
}
?>
<?php medicationRenderSection('Informasi Umum'); ?>
<?php medicationRenderRows(medicationGeneralRows($data)); ?>

<?php if ($canUpdate): ?>
    <div class="mt-3 mb-2">
        <button type="button" class="btn btn-md btn-primary w-100 multi-form-add" data-medication-id="<?= $id ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Satuan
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
                <th scope="col">Satuan</th>
                <th scope="col">Kode</th>
                <th scope="col" class="text-end">Konversi</th>
                <th scope="col" class="text-end">Stok</th>
                <?php if ($canUpdate): ?>
                    <th scope="col" class="text-center">Opsi</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!$forms): ?>
                <tr>
                    <td colspan="<?= $canUpdate ? 6 : 5 ?>" class="text-center text-muted">Belum ada multi satuan.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($forms as $index => $form): ?>
                <?php
                $stock = $data['ActualStock'] === null ? null : (float) $data['ActualStock'] * (float) $form['conversionFactor'];
                $attributes = ' data-id="' . (int) $form['medicationMultiFormId'] . '"'
                    . ' data-medication-id="' . $id . '"'
                    . ' data-name="' . medicationEscape($form['medicationFormName']) . '"'
                    . ' data-code="' . medicationEscape($form['medicationFormCode']) . '"'
                    . ' data-display="' . medicationEscape($form['medicationFormDisplay']) . '"'
                    . ' data-system="' . medicationEscape($form['medicationFormSystem']) . '"'
                    . ' data-factor="' . medicationEscape($form['conversionFactor']) . '"';
                ?>
                <tr>
                    <td class="text-center"><?= $index + 1 ?></td>
                    <td><?= medicationEscape($form['medicationFormName']) ?></td>
                    <td><?= medicationEscape($form['medicationFormCode'] ?: '-') ?></td>
                    <td class="text-end"><?= medicationEscape(medicationNumber($form['conversionFactor'])) ?></td>
                    <td class="text-end"><?= medicationEscape(medicationNumber($stock)) ?></td>
                    <?php if ($canUpdate): ?>
                        <td class="text-center">
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Opsi">
                                    <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><button type="button" class="dropdown-item multi-form-edit"<?= $attributes ?>><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</button></li>
                                    <li><button type="button" class="dropdown-item text-danger multi-form-delete"<?= $attributes ?>><i class="bi bi-trash me-1" aria-hidden="true"></i>Delete</button></li>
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
