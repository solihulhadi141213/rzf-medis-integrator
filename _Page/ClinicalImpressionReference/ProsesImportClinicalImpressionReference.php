<?php
/**
 * ProsesImportClinicalImpressionReference.php
 * Import referensi evaluasi klinis dari file Excel (template TemplateClinicalImpressionReference.xlsx, maks. 2 MB).
 * Setiap baris divalidasi seperti form Tambah (termasuk duplikat terhadap database dan baris sebelumnya,
 * karena baris valid langsung disimpan) lalu disimpan satu per satu. Hasil per baris dikembalikan ke modal.
 */

use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionReferenceHasAccess('Import Clinical Impression Reference')) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The import request is invalid.'], 405);
}
clinicalImpressionReferenceRequireCsrf();

// ---------- Validasi File ----------
$file = $_FILES['file_clinical_impression_reference'] ?? null;
$uploadError = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The file must not exceed 2 MB. Split the data into several files.'], 422);
}
if ($uploadError !== UPLOAD_ERR_OK) {
    $message = $uploadError === UPLOAD_ERR_NO_FILE ? 'Select an Excel file first.' : 'The file could not be uploaded.';
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => $message], 422);
}

$fileName = (string) ($file['name'] ?? '');
$temporaryPath = (string) ($file['tmp_name'] ?? '');
$fileSize = (int) ($file['size'] ?? 0);
$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
if (!in_array($extension, ['xlsx', 'xls'], true) || !is_uploaded_file($temporaryPath)) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The file must be an .xlsx or .xls file.'], 422);
}
if ($fileSize < 1 || $fileSize > clinicalImpressionReferenceImportMaxBytes()) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The file must not exceed 2 MB. Split the data into several files.'], 422);
}

// ---------- Baca File ----------
$expectedHeaders = clinicalImpressionReferenceImportHeaders();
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
    error_log('[ClinicalImpressionReference import read] ' . $exception->getMessage());
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The Excel file could not be read. Use the clinical impression reference template.'], 422);
}
if ($headers !== $expectedHeaders) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The Excel header does not match the clinical impression reference template.'], 422);
}
$lastRow = $sheet->getHighestDataRow();
if ($lastRow < 2) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The Excel file has no data to import.'], 422);
}

// ---------- Proses Baris per Baris ----------
$results = [];
$successCount = 0;
$failedCount = 0;
$accountId = clinicalImpressionReferenceAccountId();
$keys = ['no', 'clinical_impression_name', 'clinical_impression_code', 'clinical_impression_display', 'clinical_impression_system'];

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
    $label = $source['clinical_impression_name'] !== '' ? $source['clinical_impression_name'] : '-';

    try {
        $data = clinicalImpressionReferenceValidate($source);
        $duplicate = clinicalImpressionReferenceFindDuplicate($data);
        if ($duplicate !== null) {
            throw new InvalidArgumentException($duplicate);
        }
        clinicalImpressionReferenceInsert($data, $accountId);
        $successCount++;
        $results[] = ['row' => $rowNumber, 'name' => $label, 'status' => 'success', 'message' => 'Saved.'];
    } catch (InvalidArgumentException $exception) {
        $failedCount++;
        $results[] = ['row' => $rowNumber, 'name' => $label, 'status' => 'error', 'message' => $exception->getMessage()];
    } catch (Throwable $exception) {
        $failedCount++;
        error_log('[ClinicalImpressionReference import row ' . $rowNumber . '] ' . $exception->getMessage());
        $results[] = ['row' => $rowNumber, 'name' => $label, 'status' => 'error', 'message' => 'The row could not be saved because of a database error.'];
    }
}

if ($results === []) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The Excel file has no data to import.'], 422);
}

LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Import Clinical Impression Reference');
clinicalImpressionReferenceJson([
    'status'  => 'success',
    'message' => 'Import selesai: ' . $successCount . ' berhasil, ' . $failedCount . ' gagal.',
    'summary' => ['success' => $successCount, 'failed' => $failedCount],
    'results' => $results,
]);
