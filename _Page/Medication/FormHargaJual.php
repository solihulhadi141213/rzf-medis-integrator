<?php
/**
 * FormHargaJual.php
 * Menampilkan preview informasi umum obat/alkes dan daftar harga jual (tabel medication_selling_price).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = medicationLoadForFragment('Detail Medication');
$id   = (int) $data['medicationId'];
$canUpdate = medicationHasAccess('Update Medication');

try {
    $stmt = $Conn->prepare(
        'SELECT medicationSellingPriceId, medicationSellingPriceName, medicationSellingPriceDescription, medicationSellingPrice
         FROM medication_selling_price WHERE medicationId = :id ORDER BY medicationSellingPriceId ASC'
    );
    $stmt->execute([':id' => $id]);
    $prices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Medication selling price list] ' . $exception->getMessage());
    echo '<div class="alert alert-danger mb-0">Gagal memuat daftar harga jual.</div>';
    exit;
}
?>
<?php medicationRenderSection('Informasi Umum'); ?>
<?php medicationRenderRows(medicationGeneralRows($data, true)); ?>

<?php if ($canUpdate): ?>
    <div class="mt-3 mb-2">
        <button type="button" class="btn btn-md btn-primary w-100 price-add" data-medication-id="<?= $id ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Harga Jual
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
                <th scope="col">Kategori</th>
                <th scope="col" class="text-end">Harga</th>
                <th scope="col" class="text-center">Opsi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$prices): ?>
                <tr>
                    <td colspan="4" class="text-center text-muted">Belum ada harga jual.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($prices as $index => $price): ?>
                <?php
                $attributes = ' data-id="' . (int) $price['medicationSellingPriceId'] . '"'
                    . ' data-medication-id="' . $id . '"'
                    . ' data-name="' . medicationEscape($price['medicationSellingPriceName']) . '"'
                    . ' data-description="' . medicationEscape($price['medicationSellingPriceDescription']) . '"'
                    . ' data-price="' . medicationEscape(medicationFormatInputNumber($price['medicationSellingPrice'])) . '"'
                    . ' data-price-label="' . medicationEscape(medicationRupiah($price['medicationSellingPrice'])) . '"';
                ?>
                <tr>
                    <td class="text-center"><?= $index + 1 ?></td>
                    <td><button type="button" class="btn btn-link p-0 text-start text-decoration-none price-detail"<?= $attributes ?>><?= medicationTruncate($price['medicationSellingPriceName']) ?></button></td>
                    <td class="text-end text-nowrap"><?= medicationEscape(medicationRupiah($price['medicationSellingPrice'])) ?></td>
                    <td class="text-center">
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Opsi">
                                <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><button type="button" class="dropdown-item price-detail"<?= $attributes ?>><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>
                                <?php if ($canUpdate): ?>
                                    <li><button type="button" class="dropdown-item price-edit"<?= $attributes ?>><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</button></li>
                                    <li><button type="button" class="dropdown-item text-danger price-delete"<?= $attributes ?>><i class="bi bi-trash me-1" aria-hidden="true"></i>Delete</button></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php exit; ?>
