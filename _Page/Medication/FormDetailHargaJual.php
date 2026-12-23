<?php
/**
 * FormDetailHargaJual.php
 * Menampilkan informasi umum obat/alkes dan informasi lengkap satu kategori harga jual.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = medicationLoadForFragment('Detail Medication');
$priceId = medicationPostId('medicationSellingPriceId');

$price = null;
if ($priceId > 0) {
    try {
        $stmt = $Conn->prepare(
            'SELECT medicationSellingPriceName, medicationSellingPriceDescription, medicationSellingPrice
             FROM medication_selling_price
             WHERE medicationSellingPriceId = :id AND medicationId = :medicationId
             LIMIT 1'
        );
        $stmt->execute([':id' => $priceId, ':medicationId' => (int) $data['medicationId']]);
        $price = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $exception) {
        error_log('[Medication selling price detail] ' . $exception->getMessage());
        $price = null;
    }
}
if (!$price) {
    echo '<div class="alert alert-danger mb-0">Data harga jual tidak ditemukan.</div>';
    exit;
}

// ---------- Informasi Umum dan Kategori Harga ----------
medicationRenderSection('Informasi Umum');
medicationRenderRows(medicationGeneralRows($data));
medicationRenderSection('Kategori Harga');
medicationRenderRows([
    'Kategori'   => medicationEscape($price['medicationSellingPriceName']),
    'Deskripsi'  => nl2br(medicationEscape(($price['medicationSellingPriceDescription'] ?? '') !== '' ? $price['medicationSellingPriceDescription'] : '-')),
    'Harga Jual' => medicationEscape(medicationRupiah($price['medicationSellingPrice'])),
]);
exit;
