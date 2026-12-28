<?php
/**
 * ProsesHargaJual.php
 * Memproses tambah, edit, dan hapus harga jual obat/alkes (tabel medication_selling_price).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('Update Medication')) {
    medicationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationRequireCsrf();

// ---------- Ambil Input ----------
$action       = medicationInput('action');
$medicationId = medicationPostId('medicationId');
$priceId      = medicationPostId('medicationSellingPriceId');
if (!in_array($action, ['create', 'update', 'delete'], true) || $medicationId < 1 || ($action !== 'create' && $priceId < 1)) {
    medicationJson(['status' => 'error', 'message' => 'The selling price request is invalid.'], 422);
}

try {
    // ---------- Pastikan data induk dan harga ada ----------
    $parent = $Conn->prepare('SELECT 1 FROM medication WHERE medicationId = :id LIMIT 1');
    $parent->execute([':id' => $medicationId]);
    if (!$parent->fetchColumn()) {
        medicationJson(['status' => 'error', 'message' => 'The medication was not found.'], 404);
    }
    if ($action !== 'create') {
        $owned = $Conn->prepare('SELECT 1 FROM medication_selling_price WHERE medicationSellingPriceId = :id AND medicationId = :medicationId LIMIT 1');
        $owned->execute([':id' => $priceId, ':medicationId' => $medicationId]);
        if (!$owned->fetchColumn()) {
            medicationJson(['status' => 'error', 'message' => 'The selling price was not found.'], 404);
        }
    }

    // ---------- Hapus ----------
    if ($action === 'delete') {
        $Conn->prepare('DELETE FROM medication_selling_price WHERE medicationSellingPriceId = :id AND medicationId = :medicationId')
            ->execute([':id' => $priceId, ':medicationId' => $medicationId]);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication');
        medicationJson(['status' => 'success', 'message' => 'Selling price deleted successfully.']);
    }

    // ---------- Validasi Input Tambah/Edit ----------
    $name        = medicationInput('medicationSellingPriceName');
    $description = medicationInput('medicationSellingPriceDescription');
    if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
        medicationJson(['status' => 'error', 'message' => 'Price category is required and must not exceed 100 characters.'], 422);
    }
    if (mb_strlen($description, 'UTF-8') > 255) {
        medicationJson(['status' => 'error', 'message' => 'Description must not exceed 255 characters.'], 422);
    }
    try {
        $price = medicationParseDecimal(medicationNormalizeInputNumber(medicationInput('medicationSellingPrice')), 'Selling price');
    } catch (InvalidArgumentException $exception) {
        medicationJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }
    if ($price === null) {
        medicationJson(['status' => 'error', 'message' => 'Selling price is required.'], 422);
    }

    // Satu kategori harga hanya boleh terdaftar sekali pada obat/alkes yang sama
    $duplicate = $Conn->prepare(
        'SELECT 1 FROM medication_selling_price
         WHERE medicationId = :medicationId AND medicationSellingPriceName = :name AND medicationSellingPriceId <> :id LIMIT 1'
    );
    $duplicate->execute([':medicationId' => $medicationId, ':name' => $name, ':id' => $priceId]);
    if ($duplicate->fetchColumn()) {
        medicationJson(['status' => 'error', 'message' => 'Price category "' . $name . '" is already registered for this medication.'], 422);
    }

    // ---------- Simpan ----------
    $parameters = [
        ':medicationId' => $medicationId,
        ':name'         => $name,
        ':description'  => $description !== '' ? $description : null,
        ':price'        => $price,
    ];
    if ($action === 'create') {
        $Conn->prepare(
            'INSERT INTO medication_selling_price (medicationId, medicationSellingPriceName, medicationSellingPriceDescription, medicationSellingPrice)
             VALUES (:medicationId, :name, :description, :price)'
        )->execute($parameters);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication');
        medicationJson(['status' => 'success', 'message' => 'Selling price added successfully.']);
    }

    $Conn->prepare(
        'UPDATE medication_selling_price
         SET medicationSellingPriceName = :name, medicationSellingPriceDescription = :description, medicationSellingPrice = :price
         WHERE medicationSellingPriceId = :id AND medicationId = :medicationId'
    )->execute($parameters + [':id' => $priceId]);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication');
    medicationJson(['status' => 'success', 'message' => 'Selling price updated successfully.']);
} catch (Throwable $exception) {
    error_log('[Medication selling price] ' . $exception->getMessage());
    medicationJson(['status' => 'error', 'message' => 'The selling price could not be saved.'], 500);
}
