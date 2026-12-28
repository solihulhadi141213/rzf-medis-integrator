<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data master supplier baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!supplierHasAccess('Create Supplier')) {
    supplierJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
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

// ---------- Proses Simpan ----------
try {
    $Conn->beginTransaction();

    $duplicateMessage = supplierCheckDuplicates($data);
    if ($duplicateMessage !== null) {
        $Conn->rollBack();
        supplierJson(['status' => 'error', 'message' => $duplicateMessage]);
    }

    $now = gmdate('Y-m-d H:i:s');
    $stmt = $Conn->prepare(
        'INSERT INTO supplier
            (company_name, company_contact, company_email, company_address, pic_name, pic_contact, bank_name, account_number, create_at, update_at, create_by, update_by)
         VALUES
            (:company_name, :company_contact, :company_email, :company_address, :pic_name, :pic_contact, :bank_name, :account_number, :created, :updated, :createdBy, :updatedBy)'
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
        ':created'         => $now,
        ':updated'         => $now,
        ':createdBy'       => (int)$SessionIdAkses,
        ':updatedBy'       => (int)$SessionIdAkses,
    ]);

    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Supplier');
    supplierJson(['status' => 'success', 'message' => 'Master supplier berhasil ditambahkan.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Supplier create] ' . $exception->getMessage());
    supplierJson(['status' => 'error', 'message' => 'Gagal menyimpan data supplier.']);
}
