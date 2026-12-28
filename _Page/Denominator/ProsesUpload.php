<?php
/**
 * ProsesUpload.php
 * Memproses impor data referensi denominator dari file Excel (.xlsx / .xls).
 */

use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!denominatorHasAccess('Create Medication Denominator')) {
    denominatorJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Validasi File ----------
if (
    empty($_FILES['file_denominator']['tmp_name'])
    || ($_FILES['file_denominator']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
) {
    denominatorJson(['status' => 'error', 'message' => 'Pilih file Excel yang valid.']);
}

$extension = strtolower(pathinfo((string) $_FILES['file_denominator']['name'], PATHINFO_EXTENSION));
if (!in_array($extension, ['xlsx', 'xls'], true)) {
    denominatorJson(['status' => 'error', 'message' => 'Format file harus .xlsx atau .xls.']);
}

if (($_FILES['file_denominator']['size'] ?? 0) > 10 * 1024 * 1024) {
    denominatorJson(['status' => 'error', 'message' => 'Ukuran file maksimal 10 MB.']);
}

// ---------- Proses Impor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $rows = IOFactory::load($_FILES['file_denominator']['tmp_name'])->getActiveSheet()->toArray();

    $check = $Conn->prepare('SELECT 1 FROM medication_denominator WHERE medicationDenominatorCode = :code LIMIT 1');
    $insert = $Conn->prepare(
        'INSERT INTO medication_denominator
        (medicationDenominatorName, medicationDenominatorDisplay, medicationDenominatorCode, medicationDenominatorSystem, CreateAt, CreateBy, UpdateAt, UpdateBy)
        VALUES (:name, :display, :code, :system, :createAt, :createBy, :updateAt, :updateBy)'
    );

    $success   = 0;
    $failed    = 0;
    $results   = [];
    $seenCodes = [];
    $now       = gmdate('Y-m-d H:i:s');
    $accountId = !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;

    $Conn->beginTransaction();

    foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
        $excelRow = $rowIndex + 1;

        // Abaikan baris kosong agar tidak muncul sebagai kegagalan impor.
        if (trim(implode('', array_map(static fn($value): string => trim((string) $value), $row))) === '') {
            continue;
        }

        $name    = trim((string) ($row[1] ?? ''));
        $display = trim((string) ($row[2] ?? ''));
        $code    = trim((string) ($row[3] ?? ''));
        $system  = trim((string) ($row[4] ?? ''));

        // Validasi mandatory
        if ($name === '' || $display === '' || $code === '' || $system === '') {
            $failed++;
            $results[] = [
                'row'     => $excelRow,
                'status'  => 'error',
                'message' => 'Semua kolom wajib diisi (Nama Denominator, Display, Code, System).',
            ];
            continue;
        }

        // Validasi panjang karakter sesuai struktur tabel
        if (
            mb_strlen($name, 'UTF-8') > 255
            || mb_strlen($display, 'UTF-8') > 255
            || mb_strlen($code, 'UTF-8') > 50
            || mb_strlen($system, 'UTF-8') > 255
        ) {
            $failed++;
            $results[] = [
                'row'     => $excelRow,
                'status'  => 'error',
                'message' => 'Panjang karakter melebihi batas maksimal (Code maks 50, lainnya maks 255).',
            ];
            continue;
        }

        // Validasi format URL pada kolom System
        if (!filter_var($system, FILTER_VALIDATE_URL)) {
            $failed++;
            $results[] = [
                'row'     => $excelRow,
                'status'  => 'error',
                'message' => 'Kolom System harus berupa URL yang valid.',
            ];
            continue;
        }

        // Validasi duplikat Code di dalam file Excel maupun database
        if (isset($seenCodes[$code])) {
            $failed++;
            $results[] = [
                'row'     => $excelRow,
                'status'  => 'error',
                'message' => 'Code "' . $code . '" duplikat di dalam file Excel.',
            ];
            continue;
        }

        $check->execute([':code' => $code]);
        if ($check->fetchColumn()) {
            $failed++;
            $results[] = [
                'row'     => $excelRow,
                'status'  => 'error',
                'message' => 'Code "' . $code . '" sudah ada di database.',
            ];
            continue;
        }

        $insert->bindValue(':name', $name, PDO::PARAM_STR);
        $insert->bindValue(':display', $display, PDO::PARAM_STR);
        $insert->bindValue(':code', $code, PDO::PARAM_STR);
        $insert->bindValue(':system', $system, PDO::PARAM_STR);
        $insert->bindValue(':createAt', $now, PDO::PARAM_STR);
        $insert->bindValue(':createBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $insert->bindValue(':updateAt', $now, PDO::PARAM_STR);
        $insert->bindValue(':updateBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $insert->execute();

        $seenCodes[$code] = true;
        $success++;
        $results[] = [
            'row'     => $excelRow,
            'status'  => 'success',
            'message' => 'Data berhasil diimpor.',
        ];
    }

    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Medication Denominator');
    denominatorJson([
        'status'  => 'success',
        'message' => "Import selesai. Berhasil: $success, gagal: $failed.",
        'summary' => ['success' => $success, 'failed' => $failed],
        'results' => $results,
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Denominator import] ' . $exception->getMessage());
    denominatorJson(['status' => 'error', 'message' => 'Gagal membaca atau menyimpan file Excel.']);
}
