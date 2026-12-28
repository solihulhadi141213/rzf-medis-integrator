<?php
/**
 * ProsesUpload.php
 * Memproses impor data referensi body site dari file Excel (.xlsx / .xls).
 */

use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!bodySiteHasAccess('Create Body Site')) {
    bodySiteJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Validasi File ----------
if (empty($_FILES['file_body_site']['tmp_name']) || ($_FILES['file_body_site']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    bodySiteJson(['status' => 'error', 'message' => 'Pilih file Excel yang valid.']);
}

$extension = strtolower(pathinfo((string)$_FILES['file_body_site']['name'], PATHINFO_EXTENSION));

if (!in_array($extension, ['xlsx', 'xls'], true)) {
    bodySiteJson(['status' => 'error', 'message' => 'Format file harus .xlsx atau .xls.']);
}

// ---------- Proses Impor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $rows = IOFactory::load($_FILES['file_body_site']['tmp_name'])->getActiveSheet()->toArray();

    $check = $Conn->prepare('SELECT 1 FROM body_site WHERE body_site_code = :code LIMIT 1');
    $insert = $Conn->prepare('INSERT INTO body_site (body_site_name, body_site_display, body_site_code, body_site_system, datetime_create, datetime_update, author_id, author_name) VALUES (:name, :display, :code, :system, :created, :updated, :createdBy, :createdByName)');

    $success = 0;
    $failed = 0;
    $results = [];
    $now = gmdate('Y-m-d H:i:s');

    $Conn->beginTransaction();

    foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
        $excelRow = $rowIndex + 1;
        // Kolom template: No(0), Nama Body Site(1), Display(2), Code(3), System(4)
        $name    = trim((string)($row[1] ?? ''));
        $display = trim((string)($row[2] ?? ''));
        $code    = trim((string)($row[3] ?? ''));
        $system  = trim((string)($row[4] ?? ''));

        // Abaikan baris kosong
        if (trim(implode('', array_map(static fn($value): string => trim((string)$value), $row))) === '') {
            continue;
        }

        if ($name === ''
            || mb_strlen($name, 'UTF-8') > 255
            || mb_strlen($display, 'UTF-8') > 255
            || mb_strlen($code, 'UTF-8') > 255
            || mb_strlen($system, 'UTF-8') > 255) {
            $failed++;
            $results[] = ['row' => $excelRow, 'status' => 'error', 'message' => 'Nama wajib diisi atau panjang data melebihi batas kolom.'];
            continue;
        }

        if ($code !== '') {
            $check->execute([':code' => $code]);
            if ($check->fetchColumn()) {
                $failed++;
                $results[] = ['row' => $excelRow, 'status' => 'error', 'message' => 'Kode body site sudah digunakan.'];
                continue;
            }
        }

        $insert->execute([
            ':name' => $name,
            ':display' => $display !== '' ? $display : null,
            ':code' => $code !== '' ? $code : null,
            ':system' => $system !== '' ? $system : null,
            ':created' => $now,
            ':updated' => $now,
            ':createdBy' => (int)$SessionIdAkses,
            ':createdByName' => $_SESSION['SessionNama'] ?? null,
        ]);

        $success++;
        $results[] = ['row' => $excelRow, 'status' => 'success', 'message' => 'Data berhasil diimpor.'];
    }

    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Body Site');
    bodySiteJson([
        'status' => 'success',
        'message' => "Import selesai. Berhasil: $success, gagal: $failed.",
        'summary' => ['success' => $success, 'failed' => $failed],
        'results' => $results,
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[BodySite import] ' . $exception->getMessage());
    bodySiteJson(['status' => 'error', 'message' => 'Gagal membaca atau menyimpan file Excel.']);
}
