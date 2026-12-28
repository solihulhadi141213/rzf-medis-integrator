<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan data master supplier berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!supplierHasAccess('Update Supplier')) {
    supplierJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id = filter_var($_POST['id_supplier'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    supplierJson(['status' => 'error', 'message' => 'ID supplier tidak valid.']);
}

$data = [
    'company_name'    => supplierInput('company_name'),
    'company_contact' => supplierInput('company_contact'),
    'company_email'   => supplierOptionalInput('company_email'),
    'company_address' => supplierOptionalInput('company_address'),
    'pic_name'        => supplierInput('pic_name'),
    'pic_contact'     => supplierInput('pic_contact'),
    'bank_name'       => supplierOptionalInput('bank_name'),
    'account_number'  => supplierOptionalInput('account_number'),
];

// ---------- Validasi Input ----------
$validationMessage = supplierValidateRecord($data);
if ($validationMessage !== null) {
    supplierJson(['status' => 'error', 'message' => $validationMessage]);
}

// ---------- Proses Database ----------
try {
    if (!supplierGetRecord((int)$id)) {
        supplierJson(['status' => 'error', 'message' => 'Data supplier tidak ditemukan.']);
    }

    $Conn->beginTransaction();

    $duplicateMessage = supplierCheckDuplicates($data, (int)$id);
    if ($duplicateMessage !== null) {
        $Conn->rollBack();
        supplierJson(['status' => 'error', 'message' => $duplicateMessage]);
    }

    $stmt = $Conn->prepare(
        'UPDATE supplier SET
            company_name = :company_name,
            company_contact = :company_contact,
            company_email = :company_email,
            company_address = :company_address,
            pic_name = :pic_name,
            pic_contact = :pic_contact,
            bank_name = :bank_name,
            account_number = :account_number,
            update_at = :updated,
            update_by = :updatedBy
         WHERE id_supplier = :id'
    );
    $stmt->execute([
        ':company_name'    => $data['company_name'],
        ':company_contact' => $data['company_contact'],
        ':company_email'   => $data['company_email'],
        ':company_address' => $data['company_address'],
        ':pic_name'        => $data['pic_name'],
        ':pic_contact'     => $data['pic_contact'],
        ':bank_name'       => $data['bank_name'],
        ':account_number'  => $data['account_number'],
        ':updated'         => gmdate('Y-m-d H:i:s'),
        ':updatedBy'       => (int)$SessionIdAkses,
        ':id'              => (int)$id,
    ]);

    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Supplier');
    supplierJson(['status' => 'success', 'message' => 'Master supplier berhasil diperbarui.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Supplier update] ' . $exception->getMessage());
    supplierJson(['status' => 'error', 'message' => 'Gagal memperbarui data supplier.']);
}
