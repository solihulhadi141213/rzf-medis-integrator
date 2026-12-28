<?php
    require_once __DIR__ . '/Common.php';

    if (!procedureHasAccess('Create Procedure Reference')) {
        procedureJson(['status' => 'error', 'message' => 'Akses ditolak.']);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        procedureJson(['status' => 'error', 'message' => 'Permintaan import tidak valid.']);
    }

    $file = $_FILES['file_procedure'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $message = is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            ? 'File gagal diunggah.'
            : 'Pilih file Excel terlebih dahulu.';
        procedureJson(['status' => 'error', 'message' => $message]);
    }

    $fileName = (string)($file['name'] ?? '');
    $temporaryPath = (string)($file['tmp_name'] ?? '');
    $fileSize = (int)($file['size'] ?? 0);
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    if ($fileSize < 1 || $fileSize > 10 * 1024 * 1024
        || !in_array($extension, ['xlsx', 'xls'], true)
        || !is_uploaded_file($temporaryPath)) {
        procedureJson(['status' => 'error', 'message' => 'File harus berformat .xlsx atau .xls dan berukuran maksimal 10 MB.']);
    }

    $expectedHeaders = [
        'No',
        'Kategori Tindakan',
        'Kode Kategori',
        'Display Kategori',
        'Sistem Referensi',
        'Nama Tindakan',
        'Kode Tindakan',
        'Display Tindakan',
        'Sistem Referensi',
        'Nama Body Site',
        'Kode Body Site',
        'Display Body Site',
        'Sistem Referensi Body Site',
        'Kode ICD9',
        'Deskripsi ICD9',
    ];

    try {
        require_once __DIR__ . '/../../vendor/autoload.php';
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($temporaryPath);
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($temporaryPath)->getActiveSheet();
        $headers = array_map(
            static fn($value): string => trim((string)($value ?? '')),
            $sheet->rangeToArray('A1:O1', null, true, false)[0] ?? []
        );
        if ($headers !== $expectedHeaders) {
            procedureJson(['status' => 'error', 'message' => 'Header Excel tidak sesuai template Referensi Tindakan.']);
        }
    } catch (Throwable $exception) {
        error_log('[Procedure import read] ' . $exception->getMessage());
        procedureJson(['status' => 'error', 'message' => 'File Excel tidak dapat dibaca. Pastikan menggunakan template Referensi Tindakan.']);
    }

    $lastRow = $sheet->getHighestDataRow();
    if ($lastRow < 2) {
        procedureJson(['status' => 'error', 'message' => 'File Excel tidak berisi data untuk diimpor.']);
    }

    try {
        $check = $Conn->prepare('SELECT 1 FROM procedure_reference WHERE procedureCode = :code LIMIT 1');
        $insert = $Conn->prepare('INSERT INTO procedure_reference (
                procedureCategoryName, procedureCategoryCode, procedureCategoryDipsplay, procedureCategorySystem,
                procedureName, procedureCode, procedureDisplay, procedureSystem,
                bodySiteName, bodySiteCode, bodySiteDisplay, bodySiteSystem,
                icd9Code, icd9Description, status, createAt, updateAt, createBy, updateBy
            ) VALUES (
                :procedureCategoryName, :procedureCategoryCode, :procedureCategoryDipsplay, :procedureCategorySystem,
                :procedureName, :procedureCode, :procedureDisplay, :procedureSystem,
                :bodySiteName, :bodySiteCode, :bodySiteDisplay, :bodySiteSystem,
                :icd9Code, :icd9Description, :status, :createAt, :updateAt, :createBy, :updateBy
            )');
    } catch (Throwable $exception) {
        error_log('[Procedure import prepare] ' . $exception->getMessage());
        procedureJson(['status' => 'error', 'message' => 'Gagal menyiapkan penyimpanan data import.']);
    }

    $results = [];
    $successCount = 0;
    $failedCount = 0;
    $now = gmdate('Y-m-d H:i:s');
    $createdBy = (int)$SessionIdAkses;

    for ($rowNumber = 2; $rowNumber <= $lastRow; $rowNumber++) {
        $values = $sheet->rangeToArray('A' . $rowNumber . ':O' . $rowNumber, null, true, false)[0] ?? [];
        $values = array_map(
            static fn($value): string => trim((string)($value ?? '')),
            $values
        );
        if (count(array_filter($values, static fn($value): bool => $value !== '')) === 0) {
            continue;
        }

        $optionalValue = static fn(string $value): string => $value === '-' ? '' : $value;
        $categoryName = $values[1] ?? '';
        $categoryCode = $optionalValue($values[2] ?? '');
        $categoryDisplay = $optionalValue($values[3] ?? '');
        $categorySystem = $optionalValue($values[4] ?? '');
        $procedureName = $values[5] ?? '';
        $procedureCode = $optionalValue($values[6] ?? '');
        $procedureDisplay = $optionalValue($values[7] ?? '');
        $procedureSystem = $optionalValue($values[8] ?? '');
        $bodySiteName = $values[9] ?? '';
        $bodySiteCode = $optionalValue($values[10] ?? '');
        $bodySiteDisplay = $optionalValue($values[11] ?? '');
        $bodySiteSystem = $optionalValue($values[12] ?? '');
        $icd9Code = $optionalValue($values[13] ?? '');
        $icd9Description = $optionalValue($values[14] ?? '');

        try {
            if ($categoryName === '') {
                throw new DomainException('Kategori tindakan wajib diisi.');
            }
            if ($procedureName === '') {
                throw new DomainException('Nama tindakan wajib diisi.');
            }
            if ($bodySiteName === '') {
                throw new DomainException('Nama body site wajib diisi.');
            }

            $fieldLimits = [
                'Kategori tindakan' => [$categoryName, 255],
                'Kode kategori' => [$categoryCode, 50],
                'Display kategori' => [$categoryDisplay, 255],
                'Sistem referensi kategori' => [$categorySystem, 255],
                'Nama tindakan' => [$procedureName, 255],
                'Kode tindakan' => [$procedureCode, 50],
                'Display tindakan' => [$procedureDisplay, 255],
                'Sistem referensi tindakan' => [$procedureSystem, 255],
                'Nama body site' => [$bodySiteName, 255],
                'Kode body site' => [$bodySiteCode, 50],
                'Display body site' => [$bodySiteDisplay, 255],
                'Sistem referensi body site' => [$bodySiteSystem, 255],
                'Kode ICD9' => [$icd9Code, 50],
                'Deskripsi ICD9' => [$icd9Description, 255],
            ];
            foreach ($fieldLimits as $fieldName => [$value, $maxLength]) {
                if (mb_strlen($value, 'UTF-8') > $maxLength) {
                    throw new DomainException($fieldName . ' melebihi batas panjang kolom.');
                }
            }

            $Conn->beginTransaction();
            if ($procedureCode !== '') {
                $check->execute([':code' => $procedureCode]);
                if ($check->fetchColumn()) {
                    throw new DomainException('Kode tindakan sudah terdaftar.');
                }
            }

            $insert->execute([
                ':procedureCategoryName' => $categoryName,
                ':procedureCategoryCode' => $categoryCode !== '' ? $categoryCode : null,
                ':procedureCategoryDipsplay' => $categoryDisplay !== '' ? $categoryDisplay : null,
                ':procedureCategorySystem' => $categorySystem !== '' ? $categorySystem : null,
                ':procedureName' => $procedureName,
                ':procedureCode' => $procedureCode !== '' ? $procedureCode : null,
                ':procedureDisplay' => $procedureDisplay !== '' ? $procedureDisplay : null,
                ':procedureSystem' => $procedureSystem !== '' ? $procedureSystem : null,
                ':bodySiteName' => $bodySiteName,
                ':bodySiteCode' => $bodySiteCode !== '' ? $bodySiteCode : null,
                ':bodySiteDisplay' => $bodySiteDisplay !== '' ? $bodySiteDisplay : null,
                ':bodySiteSystem' => $bodySiteSystem !== '' ? $bodySiteSystem : null,
                ':icd9Code' => $icd9Code !== '' ? $icd9Code : null,
                ':icd9Description' => $icd9Description !== '' ? $icd9Description : null,
                ':status' => 1,
                ':createAt' => $now,
                ':updateAt' => $now,
                ':createBy' => $createdBy,
                ':updateBy' => $createdBy,
            ]);
            $Conn->commit();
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
            error_log('[Procedure import row ' . $rowNumber . '] ' . $exception->getMessage());
            $failedCount++;
            $message = $exception instanceof PDOException && (string)$exception->getCode() === '23000'
                ? 'Kode tindakan sudah terdaftar.'
                : 'Gagal menyimpan baris karena kesalahan database.';
            $results[] = ['row' => $rowNumber, 'status' => 'error', 'message' => $message];
        }
    }

    if ($results === []) {
        procedureJson(['status' => 'error', 'message' => 'File Excel tidak berisi data untuk diimpor.']);
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Procedure Reference');
    procedureJson([
        'status' => 'success',
        'message' => 'Import selesai: ' . $successCount . ' berhasil, ' . $failedCount . ' gagal.',
        'summary' => ['success' => $successCount, 'failed' => $failedCount],
        'results' => $results,
    ]);
