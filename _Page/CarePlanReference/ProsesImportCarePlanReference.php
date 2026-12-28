<?php
/**
 * ProsesImportCarePlanReference.php
 * Import referensi rencana perawatan dari file Excel (template TemplateCarePlanReference.xlsx, maks. 2 MB).
 * Setiap baris divalidasi seperti form Tambah (termasuk duplikat terhadap database dan baris sebelumnya,
 * karena baris valid langsung disimpan) lalu disimpan satu per satu. Hasil per baris dikembalikan ke modal.
 */

use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanReferenceHasAccess('Import Care Plan Reference')) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    carePlanReferenceJson(['status' => 'error', 'message' => 'The import request is invalid.'], 405);
}
carePlanReferenceRequireCsrf();

// ---------- Validasi File ----------
$file = $_FILES['file_care_plan_reference'] ?? null;
$uploadError = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'The file must not exceed 2 MB. Split the data into several files.'], 422);
}
if ($uploadError !== UPLOAD_ERR_OK) {
    $message = $uploadError === UPLOAD_ERR_NO_FILE ? 'Select an Excel file first.' : 'The file could not be uploaded.';
    carePlanReferenceJson(['status' => 'error', 'message' => $message], 422);
}

$fileName = (string) ($file['name'] ?? '');
$temporaryPath = (string) ($file['tmp_name'] ?? '');
$fileSize = (int) ($file['size'] ?? 0);
$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
if (!in_array($extension, ['xlsx', 'xls'], true) || !is_uploaded_file($temporaryPath)) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'The file must be an .xlsx or .xls file.'], 422);
}
if ($fileSize < 1 || $fileSize > carePlanReferenceImportMaxBytes()) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'The file must not exceed 2 MB. Split the data into several files.'], 422);
}

// ---------- Baca File ----------
$expectedHeaders = carePlanReferenceImportHeaders();
$lastColumn = chr(64 + count($expectedHeaders));
try {
    require_once __DIR__ . '/../../vendor/autoload.php';
    $reader = IOFactory::createReaderForFile($temporaryPath);
    $reader->setReadDataOnly(true);
    $sheet = $reader->load($temporaryPath)->getActiveSheet();
    $headers = array_map(
        static fn($value): string => trim((string) ($value ?? '')),
        $sheet->rangeToArray('A1:' . $lastColumn . '1', null, true, false)[0] ?? []
    );
} catch (Throwable $exception) {
    error_log('[CarePlanReference import read] ' . $exception->getMessage());
    carePlanReferenceJson(['status' => 'error', 'message' => 'The Excel file could not be read. Use the care plan reference template.'], 422);
}
if ($headers !== $expectedHeaders) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'The Excel header does not match the care plan reference template.'], 422);
}
$lastRow = $sheet->getHighestDataRow();
if ($lastRow < 2) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'The Excel file has no data to import.'], 422);
}

// ---------- Proses Baris per Baris ----------
$results = [];
$successCount = 0;
$failedCount = 0;
$accountId = carePlanReferenceAccountId();
$keys = ['no', 'CarePlanCategoryName', 'CarePlanCategoryDisplay', 'CarePlanCategoryCode', 'CarePlanCategorySystem'];

for ($rowNumber = 2; $rowNumber <= $lastRow; $rowNumber++) {
    $values = array_map(
        static fn($value): string => trim((string) ($value ?? '')),
        $sheet->rangeToArray('A' . $rowNumber . ':' . $lastColumn . $rowNumber, null, true, false)[0] ?? []
    );
    // Kolom No tidak dihitung: baris yang hanya berisi nomor dianggap kosong
    if (count(array_filter(array_slice($values, 1), static fn(string $value): bool => $value !== '')) === 0) {
        continue;
    }
    $source = array_combine($keys, array_pad($values, count($keys), ''));
    $label = $source['CarePlanCategoryName'] !== '' ? $source['CarePlanCategoryName'] : '-';

    try {
        $data = carePlanReferenceValidate($source);
        $duplicate = carePlanReferenceFindDuplicate($data);
        if ($duplicate !== null) {
            throw new InvalidArgumentException($duplicate);
        }
        carePlanReferenceInsert($data, $accountId);
        $successCount++;
        $results[] = ['row' => $rowNumber, 'name' => $label, 'status' => 'success', 'message' => 'Saved.'];
    } catch (InvalidArgumentException $exception) {
        $failedCount++;
        $results[] = ['row' => $rowNumber, 'name' => $label, 'status' => 'error', 'message' => $exception->getMessage()];
    } catch (Throwable $exception) {
        $failedCount++;
        error_log('[CarePlanReference import row ' . $rowNumber . '] ' . $exception->getMessage());
        $results[] = ['row' => $rowNumber, 'name' => $label, 'status' => 'error', 'message' => 'The row could not be saved because of a database error.'];
    }
}

if ($results === []) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'The Excel file has no data to import.'], 422);
}

LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Import Care Plan Reference');
carePlanReferenceJson([
    'status'  => 'success',
    'message' => 'Import selesai: ' . $successCount . ' berhasil, ' . $failedCount . ' gagal.',
    'summary' => ['success' => $successCount, 'failed' => $failedCount],
    'results' => $results,
]);
