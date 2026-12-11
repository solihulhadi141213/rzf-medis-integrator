<?php

declare(strict_types=1);

date_default_timezone_set('UTC');

// Sesuaikan batas eksekusi & memori untuk dataset besar (misalnya 80.000+ baris)
@set_time_limit(180);
@ini_set('memory_limit', '512M');

require_once __DIR__ . '/../../../vendor/autoload.php';

include '../../../_Config/Connection.php';
include '../../../_Config/Helper.php';
require '../../../_Config/RateLimiter.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function sendJsonError(int $code, string $message): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'response' => ['message' => $message, 'code' => $code],
        'metadata' => [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$Limiter = new RateLimiter($Conn);
$Limiter->check('export_region');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJsonError(405, 'Request method is not allowed');
}

$apiToken = getRequestHeader('token');
if (empty($apiToken)) {
    sendJsonError(401, 'Application token is required');
}

$tempFile = null;

try {
    $stmt = $Conn->prepare(
        "SELECT t.*, k.client_id, k.api_name, k.id_api_key
         FROM api_token t
         JOIN api_key k ON t.id_api_key = k.id_api_key
         WHERE t.token = :token
         LIMIT 1"
    );
    $stmt->execute([':token' => $apiToken]);
    $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tokenData) {
        sendJsonError(401, 'Token is invalid');
    }

    $nowUtc = gmdate('Y-m-d H:i:s');
    if ($tokenData['datetime_expired'] < $nowUtc) {
        sendJsonError(401, 'Token has expired');
    }

    // Pastikan koneksi MySQL mendukung unbuffered query bila memakai PDO MySQL
    if ($Conn->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        $Conn->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
    }

    $sql = "SELECT 
                rp.provinceId, rp.name AS province_name, rp.bps AS province_bps,
                rc.cityId, rc.name AS city_name, rc.bps AS city_bps,
                rd.districtId, rd.name AS district_name, rd.bps AS district_bps,
                rv.villageId, rv.name AS village_name, rv.bps AS village_bps
            FROM region_province rp
            LEFT JOIN region_city rc ON rc.provinceId = rp.provinceId
            LEFT JOIN region_district rd ON rd.cityId = rc.cityId
            LEFT JOIN region_village rv ON rv.districtId = rd.districtId
            ORDER BY rp.name ASC, rc.name ASC, rd.name ASC, rv.name ASC";

    $stmt = $Conn->prepare($sql);
    $stmt->execute();

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Data Region');

    $headers = [
        'Province ID', 'Province Name', 'Province BPS',
        'City ID', 'City Name', 'City BPS',
        'District ID', 'District Name', 'District BPS',
        'Village ID', 'Village Name', 'Village BPS',
    ];
    $sheet->fromArray($headers, null, 'A1');

    // Gaya hanya pada baris header A1:L1
    $sheet->getStyle('A1:L1')->applyFromArray([
        'font' => ['bold' => true],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'CCCCCC'],
        ],
    ]);

    // Lebar kolom tetap jauh lebih cepat daripada setAutoSize(true) pada puluhan ribu baris
    $columnWidths = [
        'A' => 14, 'B' => 28, 'C' => 14,
        'D' => 14, 'E' => 28, 'F' => 14,
        'G' => 14, 'H' => 28, 'I' => 14,
        'J' => 16, 'K' => 30, 'L' => 16,
    ];
    foreach ($columnWidths as $col => $width) {
        $sheet->getColumnDimension($col)->setWidth($width);
    }

    // Baca baris satu per satu menggunakan fetch() (hemat memori dibanding fetchAll())
    $rowIndex = 2;
    while ($region = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $sheet->fromArray([
            $region['provinceId'] ?? '',
            $region['province_name'] ?? '',
            $region['province_bps'] ?? '',
            $region['cityId'] ?? '',
            $region['city_name'] ?? '',
            $region['city_bps'] ?? '',
            $region['districtId'] ?? '',
            $region['district_name'] ?? '',
            $region['district_bps'] ?? '',
            $region['villageId'] ?? '',
            $region['village_name'] ?? '',
            $region['village_bps'] ?? '',
        ], null, 'A' . $rowIndex, true);
        $rowIndex++;
    }

    $stmt->closeCursor();

    // Tulis ke file sementara terlebih dahulu
    $tempFile = tempnam(sys_get_temp_dir(), 'xlsx_region_');
    if ($tempFile === false) {
        throw new RuntimeException('Gagal membuat file sementara.');
    }

    $writer = new Xlsx($spreadsheet);
    // Nonaktifkan pre-calculation jika tidak ada formula agar proses tulis lebih cepat
    $writer->setPreCalculateFormulas(false);
    $writer->save($tempFile);

    // Lepaskan objek Spreadsheet sebelum streaming file
    $spreadsheet->disconnectWorksheets();
    unset($spreadsheet, $writer);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $filename = 'export_region_' . gmdate('Ymd_His') . '.xlsx';
    $fileSize = filesize($tempFile);

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Access-Control-Expose-Headers: Content-Disposition');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    if ($fileSize !== false) {
        header('Content-Length: ' . $fileSize);
    }

    readfile($tempFile);
    exit;
} catch (Throwable $e) {
    error_log('[ExportRegion] ' . $e->getMessage());
    sendJsonError(500, 'Internal Server Error');
} finally {
    if (is_string($tempFile) && is_file($tempFile)) {
        @unlink($tempFile);
    }
}