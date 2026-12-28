<?php
/** ExportWilayah.php - Mengunduh referensi wilayah dalam format Excel. */
require_once __DIR__ . '/Common.php';
wilayahRequireAccess('Export Region');
require_once __DIR__ . '/../../vendor/autoload.php';

try {
    $stmt = $Conn->query('SELECT p.name AS province_name, p.bps AS province_bps, c.name AS city_name, c.bps AS city_bps, d.name AS district_name, d.bps AS district_bps, v.name AS village_name, v.bps AS village_bps FROM region_village v INNER JOIN region_district d ON d.districtId = v.districtId INNER JOIN region_city c ON c.cityId = d.cityId INNER JOIN region_province p ON p.provinceId = c.provinceId ORDER BY p.name ASC, c.name ASC, d.name ASC, v.name ASC');
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Wilayah');
    $headers = ['No', 'Provinsi', 'BPS Provinsi', 'Kabupaten', 'BPS Kabupaten', 'Kecamatan', 'BPS Kecamatan', 'Desa', 'BPS Desa'];
    $sheet->fromArray($headers, null, 'A1');
    $rowNumber = 2;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $index => $row) {
        $sheet->fromArray([$index + 1, $row['province_name'], (string) $row['province_bps'], $row['city_name'], (string) $row['city_bps'], $row['district_name'], (string) $row['district_bps'], $row['village_name'], (string) $row['village_bps']], null, 'A' . $rowNumber);
        $rowNumber++;
    }
    foreach (range('A', 'I') as $column) $sheet->getColumnDimension($column)->setAutoSize(true);
    $sheet->freezePane('A2');
    $fileName = 'referensi-wilayah-' . gmdate('Ymd-His') . '.xlsx';
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Region');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Cache-Control: max-age=0, no-store');
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
    exit;
} catch (Throwable $exception) {
    error_log('[Wilayah export] ' . $exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Gagal membuat file export wilayah.';
}
