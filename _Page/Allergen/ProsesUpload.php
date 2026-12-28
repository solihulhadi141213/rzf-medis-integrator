<?php
/**
 * ProsesUpload.php
 * Memproses impor data referensi alergen dari file Excel (.xlsx / .xls).
 */

use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergenHasAccess('Create Allergen')) {
    allergenJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Validasi File ----------
if (empty($_FILES['file_alergen']['tmp_name']) || ($_FILES['file_alergen']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    allergenJson(['status' => 'error', 'message' => 'Pilih file Excel yang valid.']);
}

$extension = strtolower(pathinfo((string)$_FILES['file_alergen']['name'], PATHINFO_EXTENSION));

if (!in_array($extension, ['xlsx', 'xls'], true)) {
    allergenJson(['status' => 'error', 'message' => 'Format file harus .xlsx atau .xls.']);
}

// ---------- Proses Impor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $rows = IOFactory::load($_FILES['file_alergen']['tmp_name'])->getActiveSheet()->toArray();

    $categories = [
        'food'        => 'Food',
        'medication'  => 'Medication',
        'environment' => 'Environment',
        'biologic'    => 'Biologic',
    ];

    $check = $Conn->prepare('SELECT 1 FROM allergen WHERE allergenCategory = :category AND allergenName = :name LIMIT 1');
    $insert = $Conn->prepare('INSERT INTO allergen (allergenCategory, allergenName, allergenCode, allergenDisplay, allergenSystem, createAt, updateAt, createBy, updateBy) VALUES (:category, :name, :code, :display, :system, :created, :updated, :createdBy, :updatedBy)');

    $success = 0;
    $failed  = 0;
    $results = [];
    $now     = gmdate('Y-m-d H:i:s');

    $Conn->beginTransaction();

    foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
        $excelRow = $rowIndex + 1;
        $categoryRaw = mb_strtolower(trim((string)($row[1] ?? '')), 'UTF-8');
        $category    = $categories[$categoryRaw] ?? trim((string)($row[1] ?? ''));
        $name        = trim((string)($row[2] ?? ''));
        $code        = trim((string)($row[3] ?? ''));
        $display     = trim((string)($row[4] ?? ''));
        $system      = trim((string)($row[5] ?? ''));

        // Abaikan baris kosong agar tidak muncul sebagai kegagalan impor.
        if (trim(implode('', array_map(static fn($value): string => trim((string)$value), $row))) === '') {
            continue;
        }

        if (!in_array($category, array_values($categories), true)
            || $name === ''
            || mb_strlen($name, 'UTF-8') > 255
            || mb_strlen($code, 'UTF-8') > 20
            || mb_strlen($display, 'UTF-8') > 255) {
            $failed++;
            $results[] = ['row' => $excelRow, 'status' => 'error', 'message' => 'Kategori, nama, atau panjang data tidak valid.'];
            continue;
        }

        $check->execute([':category' => $category, ':name' => $name]);
        if ($check->fetchColumn()) {
            $failed++;
            $results[] = ['row' => $excelRow, 'status' => 'error', 'message' => 'Alergen dengan kategori dan nama tersebut sudah ada.'];
            continue;
        }

        $insert->execute([
            ':category'  => $category,
            ':name'      => $name,
            ':code'      => $code !== '' ? $code : null,
            ':display'   => $display !== '' ? $display : null,
            ':system'    => $system !== '' ? $system : null,
            ':created'   => $now,
            ':updated'   => $now,
            ':createdBy' => (int)$SessionIdAkses,
            ':updatedBy' => (int)$SessionIdAkses,
        ]);

        $success++;
        $results[] = ['row' => $excelRow, 'status' => 'success', 'message' => 'Data berhasil diimpor.'];
    }

    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Allergen');
    allergenJson([
        'status' => 'success',
        'message' => "Import selesai. Berhasil: $success, gagal: $failed.",
        'summary' => ['success' => $success, 'failed' => $failed],
        'results' => $results,
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Allergen import] ' . $exception->getMessage());
    allergenJson(['status' => 'error', 'message' => 'Gagal membaca atau menyimpan file Excel.']);
}
