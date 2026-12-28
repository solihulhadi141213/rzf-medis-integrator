<?php
/**
 * ProsesUpload.php
 * Memproses import data obat & alkes dari file Excel dengan validasi yang sama seperti tambah data.
 */

use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('Create Medication (Non Racikan)')) {
    medicationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationRequireCsrf();

// ---------- Validasi File ----------
$file = $_FILES['file_medication'] ?? null;
if (!is_array($file) || empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
    medicationJson(['status' => 'error', 'message' => 'Choose a valid Excel file.'], 422);
}
$extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
if (!in_array($extension, ['xlsx', 'xls'], true)) {
    medicationJson(['status' => 'error', 'message' => 'The file must be .xlsx or .xls.'], 422);
}
if ((int) ($file['size'] ?? 0) > 10 * 1024 * 1024) {
    medicationJson(['status' => 'error', 'message' => 'The file must not exceed 10 MB.'], 422);
}

// ---------- Baca File ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';
    // Hanya reader Excel yang diizinkan, sehingga file lain ditolak walau ekstensinya diganti
    $rows = IOFactory::load($file['tmp_name'], 0, ['Xlsx', 'Xls'])->getActiveSheet()->toArray(null, true, false, false);
} catch (Throwable $exception) {
    error_log('[Medication import read] ' . $exception->getMessage());
    medicationJson(['status' => 'error', 'message' => 'The Excel file could not be read.'], 422);
}

// ---------- Pemetaan kolom template (indeks 0 = No) ----------
$columnMap = [
    1  => 'satuSehatCode',
    2  => 'medicationLocalCode',
    3  => 'medicationName',
    4  => 'medicationGroup',
    5  => 'medicationCategory',
    6  => 'kfaCode',
    7  => 'kfaDisplay',
    8  => 'kfaSystem',
    9  => 'medicationFormName',
    10 => 'medicationFormCode',
    11 => 'medicationFormDisplay',
    12 => 'medicationFormSystem',
    13 => 'medicationTypeCode',
    14 => 'medicationTypeDisplay',
    15 => 'medicationTypeSystem',
    16 => 'manufacturerId',
    17 => 'manufacturerName',
    18 => 'medicationIngredient',
    19 => 'CostPrice',
    20 => 'ActualStock',
    21 => 'MinimumStock',
    22 => 'medicationStatus',
];
// Nilai enum dibaca tanpa membedakan huruf besar/kecil
$enumMap = [
    'medicationGroup'  => ['medication' => 'Medication', 'device' => 'Device', 'obat' => 'Medication', 'alkes' => 'Device'],
    'medicationStatus' => ['available' => 'Available', 'registered' => 'Registered', 'deleted' => 'Deleted'],
];

// ---------- Proses Import ----------
$success = 0;
$failed  = 0;
$results = [];
$accountId = !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;

try {
    $Conn->beginTransaction();

    foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
        $excelRow = $rowIndex + 1;

        // Abaikan baris kosong
        if (trim(implode('', array_map(static fn($value): string => trim((string) $value), $row))) === '') {
            continue;
        }

        $data = [];
        foreach ($columnMap as $index => $field) {
            $data[$field] = trim((string) ($row[$index] ?? ''));
        }
        foreach ($enumMap as $field => $map) {
            $data[$field] = $map[mb_strtolower($data[$field], 'UTF-8')] ?? $data[$field];
        }
        $data['medicationTypeCode'] = strtoupper($data['medicationTypeCode']);

        // Validasi sama seperti tambah data; duplikat dalam file terdeteksi karena baris sebelumnya sudah tersimpan pada transaksi ini
        try {
            $validated = medicationValidateRecord($data, 0, false);
            medicationInsert($validated, $accountId);
            $success++;
            $results[] = ['row' => $excelRow, 'status' => 'success', 'message' => 'Imported: ' . $validated['medicationName']];
        } catch (InvalidArgumentException $exception) {
            $failed++;
            $results[] = ['row' => $excelRow, 'status' => 'error', 'message' => $exception->getMessage()];
        } catch (PDOException $exception) {
            $failed++;
            error_log('[Medication import row ' . $excelRow . '] ' . $exception->getMessage());
            $results[] = [
                'row'     => $excelRow,
                'status'  => 'error',
                'message' => $exception->getCode() === '23000' ? 'The code or Medication ID is already registered.' : 'The row could not be saved.',
            ];
        }
    }

    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Medication (Non Racikan)');
    medicationJson([
        'status'  => 'success',
        'message' => 'Import finished. Succeeded: ' . $success . ', failed: ' . $failed . '.',
        'summary' => ['success' => $success, 'failed' => $failed],
        'results' => $results,
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Medication import] ' . $exception->getMessage());
    medicationJson(['status' => 'error', 'message' => 'The import could not be completed. No data was saved.'], 500);
}
