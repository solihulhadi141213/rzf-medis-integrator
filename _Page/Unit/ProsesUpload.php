<?php
/**
 * ProsesUpload.php
 * Memproses impor data referensi Unit/Satuan dari file Excel (.xlsx / .xls).
 * Setiap baris disimpan satu per satu; hasil per baris dikembalikan sebagai notifikasi.
 */

use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!unitHasAccess('Create Unit Reference')) {
    unitJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Validasi File ----------
$file = $_FILES['file_unit'] ?? null;
if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    unitJson(['status' => 'error', 'message' => 'Pilih file Excel yang valid.']);
}

$extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
if (!in_array($extension, ['xlsx', 'xls'], true)) {
    unitJson(['status' => 'error', 'message' => 'Format file harus .xlsx atau .xls.']);
}

if ((int)$file['size'] > UNIT_MAX_UPLOAD_BYTES) {
    unitJson(['status' => 'error', 'message' => 'Ukuran file melebihi 2 MB. Bagi data menjadi beberapa file.']);
}

// ---------- Proses Impor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    // Sheet pertama adalah data referensi; baris pertama adalah header.
    $rows = IOFactory::load($file['tmp_name'])->getSheet(0)->toArray();

    $insert = $Conn->prepare('INSERT INTO unit_reference (unitName, unitDisplay, unitCode, unitSystem, CreateAt, CreateBy) VALUES (:name, :display, :code, :system, :createAt, :createBy)');
    $now = gmdate('Y-m-d H:i:s');

    $success = 0;
    $failed  = 0;
    $results = [];

    foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
        $excelRow = $rowIndex + 1;

        // Abaikan baris kosong
        if (trim(implode('', array_map(static fn($value): string => trim((string)$value), $row))) === '') {
            continue;
        }

        // Kolom template: No(0), Unit/Satuan(1), Display(2), Kode(3), System(4)
        $data = [
            'name'    => trim((string)($row[1] ?? '')),
            'display' => trim((string)($row[2] ?? '')),
            'code'    => trim((string)($row[3] ?? '')),
            'system'  => trim((string)($row[4] ?? '')),
        ];

        // Validasi kolom
        $error = unitValidate($data);
        if ($error === null && unitDisplayExists($data['display'])) {
            $error = 'Display unit/satuan sudah digunakan.';
        }
        if ($error !== null) {
            $failed++;
            $results[] = ['row' => $excelRow, 'status' => 'error', 'message' => $error];
            continue;
        }

        // Simpan baris per baris
        try {
            $insert->execute([
                ':name'    => $data['name'],
                ':display' => $data['display'],
                ':code'    => $data['code'],
                ':system'   => $data['system'],
                ':createAt' => $now,
                ':createBy' => (int)$SessionIdAkses,
            ]);
            $success++;
            $results[] = ['row' => $excelRow, 'status' => 'success', 'message' => 'Data berhasil diimpor.'];
        } catch (Throwable $exception) {
            error_log('[Unit import row ' . $excelRow . '] ' . $exception->getMessage());
            $failed++;
            $results[] = ['row' => $excelRow, 'status' => 'error', 'message' => 'Gagal menyimpan data ke database.'];
        }
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Unit Reference');
    unitJson([
        'status'  => 'success',
        'message' => "Import selesai. Berhasil: $success, gagal: $failed.",
        'summary' => ['success' => $success, 'failed' => $failed],
        'results' => $results,
    ]);
} catch (Throwable $exception) {
    error_log('[Unit import] ' . $exception->getMessage());
    unitJson(['status' => 'error', 'message' => 'Gagal membaca atau menyimpan file Excel.']);
}
