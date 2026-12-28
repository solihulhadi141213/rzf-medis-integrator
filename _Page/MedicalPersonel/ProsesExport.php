<?php
/**
 * ProsesExport.php
 * Mengekspor seluruh data tenaga medis ke file Excel.
 */

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('List Medical Personel')) {
    http_response_code(403);
    exit('Access denied.');
}

try {
    require_once __DIR__ . '/../../vendor/autoload.php';
    $stmt = $Conn->query(
        'SELECT mp.medicalPersonelCategory, mp.name, mp.nik, mp.id_practitioner, mp.gender,
                mp.email, mp.phone, mp.citizenshipStatus, rp.name AS provinceName,
                rc.name AS cityName, rd.name AS districtName, rv.name AS villageName,
                mp.postalCode, mp.address, mp.status
         FROM medical_personel AS mp
         LEFT JOIN region_province AS rp ON rp.provinceId = mp.provinceId
         LEFT JOIN region_city AS rc ON rc.cityId = mp.cityId
         LEFT JOIN region_district AS rd ON rd.districtId = mp.districtId
         LEFT JOIN region_village AS rv ON rv.villageId = mp.villageId
         ORDER BY mp.medicalPersonelId DESC'
    );
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Tenaga Medis');
    $headers = [
        'No',
        'Kategori Praktisi',
        'Nama Praktisi',
        'NIK',
        'ID Practitioner',
        'Jenis Kelamin',
        'Alamat Email',
        'No. Kontak',
        'Status Warga Negara',
        'Provinsi',
        'Kabupaten/Kota',
        'Kecamatan',
        'Desa/Kelurahan',
        'Kode Pos',
        'Alamat Selengkapnya',
        'Status',
    ];
    $sheet->fromArray($headers, null, 'A1');
    $sheet->getStyle('A1:P1')->applyFromArray([
        'font' => ['bold' => true],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    foreach ($rows as $index => $row) {
        $rowNumber = $index + 2;
        $values = [
            (string)($index + 1),
            (string)$row['medicalPersonelCategory'],
            (string)$row['name'],
            (string)($row['nik'] ?? ''),
            (string)($row['id_practitioner'] ?? ''),
            $row['gender'] === 'Male' ? 'Laki-laki' : 'Perempuan',
            (string)($row['email'] ?? ''),
            (string)($row['phone'] ?? ''),
            (string)$row['citizenshipStatus'],
            (string)($row['provinceName'] ?? ''),
            (string)($row['cityName'] ?? ''),
            (string)($row['districtName'] ?? ''),
            (string)($row['villageName'] ?? ''),
            (string)($row['postalCode'] ?? ''),
            (string)($row['address'] ?? ''),
            (int)$row['status'] === 1 ? 'Active' : 'Inactive',
        ];
        foreach ($values as $columnIndex => $value) {
            $column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1);
            $sheet->setCellValueExplicit($column . $rowNumber, $value, DataType::TYPE_STRING);
        }
        $sheet->getStyle('A' . $rowNumber . ':P' . $rowNumber)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }

    foreach (range('A', 'P') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    $filename = 'Master_Tenaga_Medis_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Medical Personel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[MedicalPersonel export] ' . $exception->getMessage());
    http_response_code(500);
    exit('Unable to generate the export file.');
}
