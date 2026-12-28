<?php
/**
 * ProsesUpload.php
 * Memproses impor data master supplier dari file Excel (.xlsx / .xls).
 */

use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!supplierHasAccess('Create Supplier')) {
    supplierJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Validasi File ----------
$file = $_FILES['file_supplier'] ?? [];
if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    supplierJson(['status' => 'error', 'message' => 'Pilih file Excel yang valid.']);
}

$tmpFile = (string)$file['tmp_name'];
$originalName = (string)($file['name'] ?? '');
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

if (!in_array($extension, ['xlsx', 'xls'], true)) {
    supplierJson(['status' => 'error', 'message' => 'Format file harus .xlsx atau .xls.']);
}

// Batas ukuran file maksimal 10 MB.
$maxSize = 10 * 1024 * 1024;
if ((int)($file['size'] ?? 0) > $maxSize) {
    supplierJson(['status' => 'error', 'message' => 'Ukuran file maksimal 10 MB.']);
}

// Validasi MIME type memakai detector bawaan PHP.
if (!class_exists('finfo')) {
    supplierJson(['status' => 'error', 'message' => 'Server tidak mendukung validasi file.']);
}
$mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($tmpFile);
$allowedMime = [
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-excel',
];
if (!in_array($mimeType, $allowedMime, true)) {
    @unlink($tmpFile);
    supplierJson(['status' => 'error', 'message' => 'MIME type file tidak valid.']);
}

// ---------- Proses Impor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $rows = IOFactory::load($tmpFile)->getActiveSheet()->toArray();
} catch (Throwable $exception) {
    @unlink($tmpFile);
    error_log('[Supplier import] ' . $exception->getMessage());
    supplierJson(['status' => 'error', 'message' => 'Gagal membaca file Excel.']);
}

$success = 0;
$failed  = 0;
$results = [];
$now     = gmdate('Y-m-d H:i:s');

try {
    $insert = $Conn->prepare(
        'INSERT INTO supplier
            (company_name, company_contact, company_email, company_address, pic_name, pic_contact, bank_name, account_number, create_at, update_at, create_by, update_by)
         VALUES
            (:company_name, :company_contact, :company_email, :company_address, :pic_name, :pic_contact, :bank_name, :account_number, :created, :updated, :createdBy, :updatedBy)'
    );

    $Conn->beginTransaction();

    // Baris pertama dianggap header, data dimulai dari baris kedua.
    foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
        $excelRow = (int)$rowIndex + 1;

        // Abaikan baris kosong.
        $isEmpty = true;
        foreach ((array)$row as $cell) {
            if (trim((string)$cell) !== '') {
                $isEmpty = false;
                break;
            }
        }
        if ($isEmpty) {
            continue;
        }

        // Petakan kolom sesuai urutan template.
        $data = [
            'company_name'    => trim((string)($row[0] ?? '')),
            'company_contact' => trim((string)($row[1] ?? '')),
            'company_email'   => trim((string)($row[2] ?? '')),
            'company_address' => trim((string)($row[3] ?? '')),
            'pic_name'        => trim((string)($row[4] ?? '')),
            'pic_contact'     => trim((string)($row[5] ?? '')),
            'bank_name'       => trim((string)($row[6] ?? '')),
            'account_number'  => trim((string)($row[7] ?? '')),
        ];

        // Validasi mandatory, format, dan panjang karakter.
        $validationMessage = supplierValidateRecord($data);
        if ($validationMessage !== null) {
            $failed++;
            $results[] = ['row' => $excelRow, 'status' => 'error', 'message' => $validationMessage];
            continue;
        }

        // Validasi duplikat terhadap data tersimpan dan data yang sudah masuk pada batch ini.
        $duplicateMessage = supplierCheckDuplicates($data);
        if ($duplicateMessage !== null) {
            $failed++;
            $results[] = ['row' => $excelRow, 'status' => 'error', 'message' => $duplicateMessage];
            continue;
        }

        $insert->execute([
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

        $success++;
        $results[] = ['row' => $excelRow, 'status' => 'success', 'message' => 'Data berhasil diimpor.'];
    }

    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    @unlink($tmpFile);
    error_log('[Supplier import] ' . $exception->getMessage());
    supplierJson(['status' => 'error', 'message' => 'Gagal menyimpan data hasil impor.']);
}

// Bersihkan file temporer setelah proses selesai.
@unlink($tmpFile);

LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Supplier');
supplierJson([
    'status'  => 'success',
    'message' => "Import selesai. Berhasil: $success, gagal: $failed.",
    'summary' => ['success' => $success, 'failed' => $failed],
    'results' => $results,
]);
