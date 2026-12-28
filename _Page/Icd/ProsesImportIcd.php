<?php
/**
 * ProsesImportIcd.php
 * Mengimpor baris referensi ICD dari file Excel secara terpisah.
 */

require_once __DIR__ . '/Common.php';

if (!icdHasAccess('Create ICD')) {
    icdJson(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
}
icdRequireCsrf();

if (!isset($_FILES['file_icd']) || ($_FILES['file_icd']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    icdJson(['status' => 'error', 'message' => 'Pilih file Excel yang valid.'], 422);
}

$file = $_FILES['file_icd'];
if ((int) $file['size'] < 1 || (int) $file['size'] > 2 * 1024 * 1024
    || strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'xlsx'
    || !is_uploaded_file((string) $file['tmp_name'])) {
    icdJson(['status' => 'error', 'message' => 'File harus berformat .xlsx dan berukuran maksimal 2 MB.'], 422);
}

$expectedHeaders = ['No', 'Kode', 'Long Description', 'Short Description', 'ICD'];
$results = [];
$successCount = 0;
$failedCount = 0;

try {
    require_once __DIR__ . '/../../vendor/autoload.php';
    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile((string) $file['tmp_name']);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load((string) $file['tmp_name']);
    $sheet = $spreadsheet->getActiveSheet();
    $headers = array_map(
        static fn($value): string => trim((string) ($value ?? '')),
        $sheet->rangeToArray('A1:E1', null, true, false)[0] ?? []
    );
    if ($headers !== $expectedHeaders) {
        icdJson(['status' => 'error', 'message' => 'Header Excel tidak sesuai template ICD.'], 422);
    }

    $check = $Conn->prepare('SELECT 1 FROM icd WHERE kode = :kode LIMIT 1');
    $insert = $Conn->prepare('INSERT INTO icd (kode, long_des, short_des, icd) VALUES (:kode, :long_des, :short_des, :icd)');
    $lastRow = $sheet->getHighestDataRow();

    for ($rowNumber = 2; $rowNumber <= $lastRow; $rowNumber++) {
        $values = $sheet->rangeToArray('A' . $rowNumber . ':E' . $rowNumber, null, true, false)[0] ?? [];
        $values = array_map(static fn($value): string => trim((string) ($value ?? '')), $values);
        if (count(array_filter($values, static fn($value): bool => $value !== '')) === 0) {
            continue;
        }

        $code = $values[1] ?? '';
        $longDescription = $values[2] ?? '';
        $shortDescription = $values[3] ?? '';
        $version = strtoupper($values[4] ?? '');
        $line = $rowNumber;

        try {
            if ($code === '' || $longDescription === '' || $shortDescription === ''
                || mb_strlen($code, 'UTF-8') > 50
                || mb_strlen($longDescription, 'UTF-8') > 255
                || mb_strlen($shortDescription, 'UTF-8') > 255
                || !in_array($version, ['ICD9', 'ICD10', 'ICD11'], true)) {
                throw new DomainException('Kode/deskripsi wajib diisi, panjang harus sesuai kolom, dan versi ICD harus ICD9, ICD10, atau ICD11.');
            }

            $Conn->beginTransaction();
            $check->execute([':kode' => $code]);
            if ($check->fetchColumn()) {
                throw new DomainException('Kode ICD sudah terdaftar.');
            }
            $insert->execute([
                ':kode' => $code,
                ':long_des' => $longDescription,
                ':short_des' => $shortDescription,
                ':icd' => $version,
            ]);
            $Conn->commit();
            $successCount++;
            $results[] = ['row' => $line, 'status' => 'success', 'message' => 'Data berhasil diimpor.'];
        } catch (DomainException $exception) {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            $failedCount++;
            $results[] = ['row' => $line, 'status' => 'error', 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            error_log('[ICD import row ' . $line . '] ' . $exception->getMessage());
            $failedCount++;
            $message = $exception instanceof PDOException && $exception->getCode() === '23000'
                ? 'Kode ICD sudah terdaftar.'
                : 'Gagal menyimpan baris karena kesalahan database.';
            $results[] = ['row' => $line, 'status' => 'error', 'message' => $message];
        }
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create ICD');
    icdJson([
        'status' => 'success',
        'message' => 'Import selesai: ' . $successCount . ' berhasil, ' . $failedCount . ' gagal.',
        'summary' => ['success' => $successCount, 'failed' => $failedCount],
        'results' => $results,
    ]);
} catch (Throwable $exception) {
    error_log('[ICD import] ' . $exception->getMessage());
    icdJson(['status' => 'error', 'message' => 'File Excel tidak dapat dibaca. Pastikan menggunakan template ICD yang disediakan.'], 422);
}
