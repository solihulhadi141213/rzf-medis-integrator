<?php
/**
 * ProsesExport.php
 * Mengekspor seluruh data master pasien ke file Excel (.xlsx).
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Export Patient')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $stmt = $Conn->query(
        'SELECT p.*,
                rp.name AS provinceName,
                rc.name AS cityName,
                rd.name AS districtName,
                rv.name AS villageName,
                ca.name AS createName,
                ua.name AS updateName
         FROM patient AS p
         LEFT JOIN region_province AS rp ON rp.provinceId = p.provinceId
         LEFT JOIN region_city AS rc ON rc.cityId = p.cityId
         LEFT JOIN region_district AS rd ON rd.districtId = p.districtId
         LEFT JOIN region_village AS rv ON rv.villageId = p.villageId
         LEFT JOIN account AS ca ON ca.accountId = p.createBy
         LEFT JOIN account AS ua ON ua.accountId = p.updateBy
         ORDER BY p.patientId DESC'
    );

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Master Pasien');

    // Header; waktu dikonversi ke zona waktu pengguna
    $headers = [
        'No', 'No.RM', 'Kategori', 'Nama Pasien', 'Gender', 'Status RM',
        'ID IHS Pasien', 'Email', 'Kontak', 'Tempat Lahir', 'Tanggal Lahir', 'NIK',
        'Agama', 'Status Pernikahan', 'Pendidikan Terakhir', 'Pekerjaan', 'Bahasa', 'Etnik/Suku Bangsa',
        'Warga Negara', 'Provinsi', 'Kab/Kota', 'Kecamatan', 'Desa', 'RT', 'RW', 'Kode Pos',
        'Alamat Lengkap', 'RM Lama', 'RM Ibu', 'No.KK', 'Kepala Keluarga',
        'Dibuat Oleh', 'Dibuat Pada', 'Diperbaharui Oleh', 'Diperbaharui Pada',
    ];
    $columnCount = count($headers);
    $lastColumn = Coordinate::stringFromColumnIndex($columnCount);
    $maritalStatuses = patientMaritalStatuses();
    $sheet->fromArray($headers, null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical'   => Alignment::VERTICAL_CENTER,
        ],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    // Baris data (seluruh data, tanpa batas)
    $rowNumber = 1;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rowNumber++;
        $values = [
            (string)($rowNumber - 1),
            (string)$row['noMedicalRecord'],
            (int)$row['isInfant'] === 1 ? 'Bayi' : 'Bukan Bayi',
            (string)$row['name'],
            patientGenderLabel($row['gender']),
            (string)$row['medicalRecordStatus'],
            (string)($row['satuSehatCode'] ?? ''),
            (string)($row['email'] ?? ''),
            (string)($row['phone'] ?? ''),
            (string)($row['birthPlace'] ?? ''),
            empty($row['birthDate']) ? '' : patientFormatDate($row['birthDate']),
            (string)($row['nik'] ?? ''),
            (string)($row['religion'] ?? ''),
            $maritalStatuses[(string)$row['martialStatus']] ?? '',
            (string)($row['lastEducation'] ?? ''),
            (string)($row['occupation'] ?? ''),
            (string)($row['language'] ?? ''),
            (string)($row['ethnic'] ?? ''),
            (string)$row['citizenshipStatus'],
            (string)($row['provinceName'] ?? ''),
            (string)($row['cityName'] ?? ''),
            (string)($row['districtName'] ?? ''),
            (string)($row['villageName'] ?? ''),
            (string)($row['rt'] ?? ''),
            (string)($row['rw'] ?? ''),
            (string)($row['postalCode'] ?? ''),
            (string)($row['address'] ?? ''),
            (string)($row['oldMedicalRecord'] ?? ''),
            (string)($row['motherMedicalRecord'] ?? ''),
            (string)($row['kkNumber'] ?? ''),
            (string)($row['kkName'] ?? ''),
            (string)($row['createName'] ?? '-'),
            patientFormatDateTime($row['createAt']),
            (string)($row['updateName'] ?? '-'),
            patientFormatDateTime($row['updateAt']),
        ];
        foreach ($values as $columnIndex => $value) {
            $cell = Coordinate::stringFromColumnIndex($columnIndex + 1) . $rowNumber;
            $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
        }
    }
    if ($rowNumber > 1) {
        $sheet->getStyle('A2:' . $lastColumn . $rowNumber)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }
    // Lebar kolom otomatis (kolom lebih dari Z, sehingga memakai indeks)
    for ($columnIndex = 1; $columnIndex <= $columnCount; $columnIndex++) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($columnIndex))->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Kirim file
    $filename = 'Master_Pasien_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Patient');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Patient export] ' . $exception->getMessage());
    http_response_code(500);
    exit('Unable to generate the export file.');
}
