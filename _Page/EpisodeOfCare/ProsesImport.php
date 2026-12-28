<?php
/**
 * ProsesImport.php
 * Memproses impor data referensi episode perawatan dari file Excel (.xlsx/.xls).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!episodeHasAccess('Create Episode Of Care Reference')) {
    episodeJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Validasi Request dan File ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    episodeJson(['status' => 'error', 'message' => 'Permintaan import tidak valid.']);
}

$file = $_FILES['file_episode'] ?? null;
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $message = is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ? 'File gagal diunggah.'
        : 'Pilih file Excel terlebih dahulu.';
    episodeJson(['status' => 'error', 'message' => $message]);
}

$fileName      = (string)($file['name'] ?? '');
$temporaryPath = (string)($file['tmp_name'] ?? '');
$fileSize      = (int)($file['size'] ?? 0);
$extension     = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
if ($fileSize < 1 || $fileSize > 10 * 1024 * 1024
    || !in_array($extension, ['xlsx', 'xls'], true)
    || !is_uploaded_file($temporaryPath)) {
    episodeJson(['status' => 'error', 'message' => 'File harus berformat .xlsx atau .xls dan berukuran maksimal 10 MB.']);
}

// ---------- Baca File Excel dan Validasi Header ----------
$expectedHeaders = [
    'No',
    'Kategori Episode Perawatan',
    'Nama Episode Perawatan',
    'Display Episode Perawatan',
    'Kode Episode Perawatan',
    'Sistem Referensi',
];

try {
    require_once __DIR__ . '/../../vendor/autoload.php';
    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($temporaryPath);
    $reader->setReadDataOnly(true);
    $sheet = $reader->load($temporaryPath)->getActiveSheet();
    $headers = array_map(
        static fn($value): string => trim((string)($value ?? '')),
        $sheet->rangeToArray('A1:F1', null, true, false)[0] ?? []
    );
    if ($headers !== $expectedHeaders) {
        episodeJson(['status' => 'error', 'message' => 'Header Excel tidak sesuai template Referensi Episode Perawatan.']);
    }
} catch (Throwable $exception) {
    error_log('[Episode import read] ' . $exception->getMessage());
    episodeJson(['status' => 'error', 'message' => 'File Excel tidak dapat dibaca. Pastikan menggunakan template Referensi Episode Perawatan.']);
}

$lastRow = $sheet->getHighestDataRow();
if ($lastRow < 2) {
    episodeJson(['status' => 'error', 'message' => 'File Excel tidak berisi data untuk diimpor.']);
}

// ---------- Siapkan Statement ----------
try {
    $insert = $Conn->prepare(
        'INSERT INTO episode_of_care_reference (
            EpisodeOfCareReferenceCategory, EpisodeOfCareReferenceName, EpisodeOfCareReferenceDisplay,
            EpisodeOfCareReferenceCode, EpisodeOfCareReferenceSystem,
            CreateBy, CreateAt, UpdateBy, UpdateAt
        ) VALUES (
            :category, :name, :display, :code, :system,
            :createBy, :createAt, :updateBy, :updateAt
        )'
    );
} catch (Throwable $exception) {
    error_log('[Episode import prepare] ' . $exception->getMessage());
    episodeJson(['status' => 'error', 'message' => 'Gagal menyiapkan penyimpanan data import.']);
}

// ---------- Proses Setiap Baris ----------
$results      = [];
$successCount = 0;
$failedCount  = 0;
$now          = gmdate('Y-m-d H:i:s');
$createdBy    = (int)$SessionIdAkses;
$seenCodes    = [];

for ($rowNumber = 2; $rowNumber <= $lastRow; $rowNumber++) {
    $values = $sheet->rangeToArray('A' . $rowNumber . ':F' . $rowNumber, null, true, false)[0] ?? [];
    $values = array_map(
        static fn($value): string => trim((string)($value ?? '')),
        $values
    );
    if (count(array_filter($values, static fn(string $value): bool => $value !== '')) === 0) {
        continue;
    }

    $data = [
        'category' => $values[1] ?? '',
        'name'     => $values[2] ?? '',
        'display'  => $values[3] ?? '',
        'code'     => $values[4] ?? '',
        'system'   => $values[5] ?? '',
    ];

    try {
        // Validasi mandatory, panjang, URL, dan duplikat kode.
        $validationError = episodeValidateInput($data, 0, false);
        if ($validationError !== null) {
            throw new DomainException($validationError);
        }
        $codeKey = mb_strtolower($data['code'], 'UTF-8');
        if (isset($seenCodes[$codeKey])) {
            throw new DomainException('Kode episode perawatan duplikat pada baris ' . $seenCodes[$codeKey] . '.');
        }
        if (episodeCodeExists($data['code'])) {
            throw new DomainException('Kode episode perawatan sudah terdaftar.');
        }

        $Conn->beginTransaction();
        $insert->execute([
            ':category' => $data['category'],
            ':name'     => $data['name'],
            ':display'  => $data['display'],
            ':code'     => $data['code'],
            ':system'   => $data['system'],
            ':createBy' => $createdBy,
            ':createAt' => $now,
            ':updateBy' => $createdBy,
            ':updateAt' => null,
        ]);
        $Conn->commit();
        $seenCodes[$codeKey] = $rowNumber;
        $successCount++;
        $results[] = ['row' => $rowNumber, 'status' => 'success', 'message' => 'Data berhasil diimpor.'];
    } catch (DomainException $exception) {
        if ($Conn->inTransaction()) {
            $Conn->rollBack();
        }
        $failedCount++;
        $results[] = ['row' => $rowNumber, 'status' => 'error', 'message' => $exception->getMessage()];
    } catch (Throwable $exception) {
        if ($Conn->inTransaction()) {
            $Conn->rollBack();
        }
        error_log('[Episode import row ' . $rowNumber . '] ' . $exception->getMessage());
        $failedCount++;
        $results[] = ['row' => $rowNumber, 'status' => 'error', 'message' => 'Gagal menyimpan baris karena kesalahan database.'];
    }
}

if ($results === []) {
    episodeJson(['status' => 'error', 'message' => 'File Excel tidak berisi data untuk diimpor.']);
}

// ---------- Respons Hasil Import ----------
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Episode Of Care Reference');
episodeJson([
    'status'  => 'success',
    'message' => 'Import selesai: ' . $successCount . ' berhasil, ' . $failedCount . ' gagal.',
    'summary' => ['success' => $successCount, 'failed' => $failedCount],
    'results' => $results,
]);
