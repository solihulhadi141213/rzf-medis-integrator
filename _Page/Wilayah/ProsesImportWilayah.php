<?php
/** ProsesImportWilayah.php - Memvalidasi dan mengimpor data Excel per baris. */
require_once __DIR__ . '/Common.php';
wilayahRequireAccess('Import Region');
wilayahRequireCsrf();
require_once __DIR__ . '/../../vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['file'])) wilayahJson(['status' => 'error', 'message' => 'Pilih file Excel terlebih dahulu.'], 422);
$file = $_FILES['file'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) wilayahJson(['status' => 'error', 'message' => 'File gagal diunggah.'], 422);
if ((int) $file['size'] < 1 || (int) $file['size'] > 20 * 1024 * 1024 || strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'xlsx') wilayahJson(['status' => 'error', 'message' => 'File harus berformat .xlsx dan maksimal 20 MB.'], 422);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
if (!in_array($mime, ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'], true)) wilayahJson(['status' => 'error', 'message' => 'Tipe file tidak valid.'], 422);
$expectedHeaders = ['No', 'Provinsi', 'BPS Provinsi', 'Kabupaten', 'BPS Kabupaten', 'Kecamatan', 'BPS Kecamatan', 'Desa', 'BPS Desa'];
$results = [];
$insertOrFind = static function (string $table, string $idColumn, string $name, string $bps, ?string $parentColumn, ?int $parentId) use ($Conn): int {
    $where = 'bps = :bps';
    $params = [':bps' => $bps];
    if ($parentColumn !== null) { $where .= ' AND ' . $parentColumn . ' = :parent_id'; $params[':parent_id'] = $parentId; }
    $select = $Conn->prepare('SELECT ' . $idColumn . ' AS id, name FROM ' . $table . ' WHERE ' . $where . ' LIMIT 1 FOR UPDATE');
    $select->execute($params);
    $existing = $select->fetch(PDO::FETCH_ASSOC);
    if ($existing) {
        if ((string) $existing['name'] !== $name) throw new DomainException('Kode BPS sudah terdaftar dengan nama berbeda.');
        return (int) $existing['id'];
    }
    $nameWhere = 'name = :name';
    $nameParams = [':name' => $name];
    if ($parentColumn !== null) { $nameWhere .= ' AND ' . $parentColumn . ' = :parent_id'; $nameParams[':parent_id'] = $parentId; }
    $nameCheck = $Conn->prepare('SELECT 1 FROM ' . $table . ' WHERE ' . $nameWhere . ' LIMIT 1 FOR UPDATE');
    $nameCheck->execute($nameParams);
    if ($nameCheck->fetchColumn()) throw new DomainException('Nama wilayah sudah digunakan dengan kode BPS berbeda.');
    if ($parentColumn === null) {
        $insert = $Conn->prepare('INSERT INTO ' . $table . ' (name, bps) VALUES (:name, :bps)');
        $insert->execute([':name' => $name, ':bps' => $bps]);
    } else {
        $insert = $Conn->prepare('INSERT INTO ' . $table . ' (name, bps, ' . $parentColumn . ') VALUES (:name, :bps, :parent_id)');
        $insert->execute([':name' => $name, ':bps' => $bps, ':parent_id' => $parentId]);
    }
    return (int) $Conn->lastInsertId();
};
try {
    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file['tmp_name']);
    $reader->setReadDataOnly(true);
    $sheet = $reader->load($file['tmp_name'])->getActiveSheet();
    $header = array_map(static fn($value): string => trim((string) $value), $sheet->rangeToArray('A1:I1', null, true, false)[0] ?? []);
    if ($header !== $expectedHeaders) wilayahJson(['status' => 'error', 'message' => 'Header Excel tidak sesuai template Wilayah.'], 422);
    $lastRow = $sheet->getHighestDataRow();
    for ($row = 2; $row <= $lastRow; $row++) {
        $values = $sheet->rangeToArray('A' . $row . ':I' . $row, null, true, false)[0] ?? [];
        $values = array_map(static fn($value): string => trim((string) ($value ?? '')), $values);
        if (count(array_filter($values, static fn($value): bool => $value !== '')) === 0) continue;
        try {
            $fields = [$values[1], $values[2], $values[3], $values[4], $values[5], $values[6], $values[7], $values[8]];
            if (in_array('', $fields, true)) throw new DomainException('Nama dan kode BPS setiap tingkat wilayah wajib diisi.');
            $limits = [[50, 11], [35, 8], [31, 7], [225, 20]];
            foreach ($limits as $index => [$nameLimit, $bpsLimit]) {
                if (mb_strlen($fields[$index * 2], 'UTF-8') > $nameLimit || mb_strlen($fields[$index * 2 + 1], 'UTF-8') > $bpsLimit) throw new DomainException('Panjang nama atau kode BPS melebihi batas kolom.');
            }
            $Conn->beginTransaction();
            $provinceId = $insertOrFind('region_province', 'provinceId', $fields[0], $fields[1], null, null);
            $cityId = $insertOrFind('region_city', 'cityId', $fields[2], $fields[3], 'provinceId', $provinceId);
            $districtId = $insertOrFind('region_district', 'districtId', $fields[4], $fields[5], 'cityId', $cityId);
            $insertOrFind('region_village', 'villageId', $fields[6], $fields[7], 'districtId', $districtId);
            $Conn->commit();
            $results[] = ['row' => $row, 'status' => 'success', 'message' => 'Data berhasil diimpor.'];
        } catch (DomainException $exception) {
            if ($Conn->inTransaction()) $Conn->rollBack();
            $results[] = ['row' => $row, 'status' => 'error', 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            if ($Conn->inTransaction()) $Conn->rollBack();
            error_log('[Wilayah import row ' . $row . '] ' . $exception->getMessage());
            $results[] = ['row' => $row, 'status' => 'error', 'message' => 'Gagal menyimpan baris karena kesalahan database.'];
        }
    }
    $successCount = count(array_filter($results, static fn($item): bool => $item['status'] === 'success'));
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Import Region');
    wilayahJson(['status' => 'success', 'message' => 'Import selesai: ' . $successCount . ' berhasil, ' . (count($results) - $successCount) . ' gagal.', 'summary' => ['success' => $successCount, 'failed' => count($results) - $successCount], 'results' => $results]);
} catch (Throwable $exception) {
    error_log('[Wilayah import] ' . $exception->getMessage());
    wilayahJson(['status' => 'error', 'message' => 'File Excel tidak dapat dibaca. Pastikan file menggunakan template yang disediakan.'], 422);
}
