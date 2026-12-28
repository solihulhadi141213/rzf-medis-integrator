<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data obat/alkes baru beserta satuan default (medication_multi_form, faktor konversi 1),
 * lalu (opsional) mengirimnya ke resource Medication SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('Create Medication (Non Racikan)')) {
    medicationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
$sendSatusehat = medicationInput('send_satusehat') === '1';
try {
    $data = medicationValidateRecord(medicationReadFormData(), 0, $sendSatusehat);
    $defaultUnit = medicationValidateDefaultUnit(medicationInput('defaultUnitName'));
    $sellingPrice = medicationParseDecimal(medicationNormalizeInputNumber(medicationInput('sellingPrice')), 'Selling price');
} catch (InvalidArgumentException $exception) {
    medicationJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Proses Database ----------
// Data obat, satuan default, dan harga jual dasar (bila diisi) disimpan dalam satu transaksi.
try {
    $Conn->beginTransaction();
    $medicationId = medicationInsert($data, !empty($SessionIdAkses) ? (int) $SessionIdAkses : null);
    medicationInsertDefaultUnit($medicationId, $defaultUnit);
    if ($sellingPrice !== null) {
        $Conn->prepare(
            'INSERT INTO medication_selling_price (medicationId, medicationSellingPriceName, medicationSellingPriceDescription, medicationSellingPrice)
             VALUES (:medicationId, :name, :description, :price)'
        )->execute([
            ':medicationId' => $medicationId,
            ':name'         => 'Harga Jual',
            ':description'  => 'Harga Dasar Penjualan',
            ':price'        => $sellingPrice,
        ]);
    }
    $Conn->commit();
} catch (PDOException $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Medication create] ' . $exception->getMessage());
    $message = $exception->getCode() === '23000'
        ? 'The code or Medication ID is already registered.'
        : 'The medication could not be saved.';
    medicationJson(['status' => 'error', 'message' => $message], 500);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Medication create] ' . $exception->getMessage());
    medicationJson(['status' => 'error', 'message' => 'The medication could not be saved.'], 500);
}

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila pengiriman gagal; pengguna dapat mengirim ulang melalui form edit.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Medication (Non Racikan)');
    medicationJson(['status' => 'success', 'message' => 'Medication saved successfully.']);
}
try {
    $satusehatId = medicationSendSatusehat($medicationId);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Medication (Non Racikan)');
    medicationJson(['status' => 'success', 'message' => 'Medication saved and sent to SATUSEHAT (ID ' . $satusehatId . ').']);
} catch (UnexpectedValueException $exception) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Medication (Non Racikan)');
    medicationJson([
        'status'  => 'success',
        'warning' => true,
        'message' => 'Medication saved, but sending to SATUSEHAT failed: ' . $exception->getMessage(),
    ]);
} catch (Throwable $exception) {
    error_log('[Medication create SATUSEHAT] ' . $exception->getMessage());
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Medication (Non Racikan)');
    medicationJson([
        'status'  => 'success',
        'warning' => true,
        'message' => 'Medication saved, but sending to SATUSEHAT failed.',
    ]);
}
