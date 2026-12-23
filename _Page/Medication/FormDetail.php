<?php
/**
 * FormDetail.php
 * Menampilkan detail lengkap obat/alkes: informasi umum, KFA, sediaan, tipe racikan,
 * manufaktur, ingredient, harga, multi stok, dan metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = medicationLoadForFragment('Detail Medication');
$id   = (int) $data['medicationId'];

try {
    $priceStmt = $Conn->prepare(
        'SELECT medicationSellingPriceName, medicationSellingPrice
         FROM medication_selling_price WHERE medicationId = :id ORDER BY medicationSellingPriceId ASC'
    );
    $priceStmt->execute([':id' => $id]);
    $prices = $priceStmt->fetchAll(PDO::FETCH_ASSOC);

    $multiStmt = $Conn->prepare(
        'SELECT medicationFormName, medicationFormCode, conversionFactor
         FROM medication_multi_form WHERE medicationId = :id ORDER BY medicationMultiFormId ASC'
    );
    $multiStmt->execute([':id' => $id]);
    $multiForms = $multiStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Medication detail] ' . $exception->getMessage());
    echo '<div class="alert alert-danger mb-0">Gagal memuat detail obat/alkes.</div>';
    exit;
}

$ingredients = medicationDecodeIngredients($data['medicationIngredient'] ?? null);
$text = static function ($value): string {
    return medicationEscape(($value ?? '') !== '' ? $value : '-');
};
?>
<?php
// ---------- Informasi Umum ----------
medicationRenderSection('Informasi Umum');
medicationRenderRows(medicationGeneralRows($data));

// ---------- Index KFA ----------
medicationRenderSection('Index KFA');
medicationRenderRows([
    'Kode KFA'    => $text($data['kfaCode']),
    'Display KFA' => $text($data['kfaDisplay']),
    'System KFA'  => $text($data['kfaSystem']),
]);

// ---------- Satuan/Sediaan Utama ----------
medicationRenderSection('Satuan/Sediaan Utama');
medicationRenderRows([
    'Nama Satuan/Sediaan'    => $text($data['medicationFormName']),
    'Kode Satuan/Sediaan'    => $text($data['medicationFormCode']),
    'Display Satuan/Sediaan' => $text($data['medicationFormDisplay']),
    'System Satuan/Sediaan'  => $text($data['medicationFormSystem']),
]);

// ---------- Tipe Racikan/Non Racikan ----------
medicationRenderSection('Tipe Racikan/Non Racikan');
medicationRenderRows([
    'Kode Tipe'    => $text($data['medicationTypeCode']),
    'Display Tipe' => $text($data['medicationTypeDisplay']),
    'System Tipe'  => $text($data['medicationTypeSystem']),
]);

// ---------- Produsen/Manufaktur ----------
medicationRenderSection('Produsen/Manufaktur');
medicationRenderRows([
    'ID Manufaktur'   => $text($data['manufacturerId']),
    'Nama Manufaktur' => $text($data['manufacturerName']),
]);
?>

<?php if ($ingredients): ?>
    <!-- Ingredient / Kandungan -->
    <?php medicationRenderSection('Ingredient / Kandungan'); ?>
    <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col" class="text-center">No</th>
                    <th scope="col">Kode</th>
                    <th scope="col">Nama Zat/Kandungan</th>
                    <th scope="col">Numerator</th>
                    <th scope="col">Denominator</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ingredients as $index => $item): ?>
                    <tr>
                        <td class="text-center"><?= $index + 1 ?></td>
                        <td><?= $text($item['kode_kfa'] ?? '') ?></td>
                        <td><?= $text($item['nama_kfa'] ?? '') ?></td>
                        <td><?= medicationEscape(trim(($item['jumlah_numerator'] ?? '') . ' ' . ($item['kode_numerator'] ?? ''))) ?></td>
                        <td><?= medicationEscape(trim(($item['jumlah_denominator'] ?? '') . ' ' . ($item['kode_denominator'] ?? ''))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<!-- Harga Pokok & Jual -->
<?php
medicationRenderSection('Harga Pokok & Jual');
$priceRows = ['Harga Pokok' => medicationEscape(medicationRupiah($data['CostPrice']))];
foreach ($prices as $price) {
    $priceRows['Harga ' . $price['medicationSellingPriceName']] = medicationEscape(medicationRupiah($price['medicationSellingPrice']));
}
medicationRenderRows($priceRows);
if (!$prices) {
    echo '<div class="text-muted small">Belum ada harga jual.</div>';
}
?>

<?php if ($multiForms): ?>
    <!-- Multi Stok -->
    <?php medicationRenderSection('Multi Stok'); ?>
    <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col" class="text-center">No</th>
                    <th scope="col" class="text-end">Stok</th>
                    <th scope="col">Satuan</th>
                    <th scope="col">Kode</th>
                    <th scope="col" class="text-end">Konversi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($multiForms as $index => $form): ?>
                    <?php $stock = $data['ActualStock'] === null ? null : (float) $data['ActualStock'] * (float) $form['conversionFactor']; ?>
                    <tr>
                        <td class="text-center"><?= $index + 1 ?></td>
                        <td class="text-end"><?= medicationEscape(medicationNumber($stock)) ?></td>
                        <td><?= $text($form['medicationFormName']) ?></td>
                        <td><?= $text($form['medicationFormCode']) ?></td>
                        <td class="text-end"><?= medicationEscape(medicationNumber($form['conversionFactor'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php
// ---------- Metadata ----------
medicationRenderSection('Metadata');
medicationRenderRows([
    'Dibuat Pada' => medicationEscape(medicationFormatDate($data['createAt'] ?? null)),
    'Dibuat Oleh' => medicationEscape(medicationFormatUser($data['createByName'] ?? null, $data['createBy'] ?? null)),
    'Diubah Pada' => medicationEscape(medicationFormatDate($data['updateAt'] ?? null)),
    'Diubah Oleh' => medicationEscape(medicationFormatUser($data['updateByName'] ?? null, $data['updateBy'] ?? null)),
]);
exit;
