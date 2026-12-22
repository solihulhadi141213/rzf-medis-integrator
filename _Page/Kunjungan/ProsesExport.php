<?php
/**
 * ProsesExport.php
 * Mengekspor seluruh data kunjungan ke file Excel (.xlsx) dengan kolom sesuai Detail Kunjungan.
 * Sementara tanpa validasi izin akses khusus; pengguna cukup sudah login.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterIsLoggedIn()) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $stmt = $Conn->query(
        "SELECT e.*,
                p.noMedicalRecord, p.motherMedicalRecord, p.nik, p.name AS patientName, p.gender,
                p.birthPlace, p.birthDate, p.isInfant,
                po.polyclinicName, ic.inpatientClassName, ir.inpatientRoomName, ib.inpatientBedCode,
                (SELECT GROUP_CONCAT(mp.name ORDER BY ep.encounterPerformerId SEPARATOR ', ')
                 FROM encounter_performer AS ep
                 INNER JOIN medical_personel AS mp ON mp.medicalPersonelId = ep.medicalPersonelId
                 WHERE ep.encounterId = e.encounterId AND ep.performerType = 'ATND') AS attenderName,
                ca.name AS createName, ua.name AS updateName
         FROM encounter AS e
         INNER JOIN patient AS p ON p.patientId = e.patientId
         LEFT JOIN polyclinic AS po ON po.polyclinicId = e.polyclinicId
         LEFT JOIN inpatient_class AS ic ON ic.inpatientClassId = e.inpatientClassId
         LEFT JOIN inpatient_room AS ir ON ir.inpatientRoomId = e.inpatientRoomId
         LEFT JOIN inpatient_bed AS ib ON ib.inpatientBedId = e.inpatientBedId
         LEFT JOIN account AS ca ON ca.accountId = e.createBy
         LEFT JOIN account AS ua ON ua.accountId = e.updateBy
         ORDER BY e.encounterId DESC"
    );

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Data Kunjungan');

    // Header; waktu dikonversi ke zona waktu pengguna
    $headers = [
        'No', 'No.Kunjungan', 'ID Encounter', 'Tanggal/Jam Daftar',
        'Kategori Pasien', 'No.RM', 'No.RM Ibu', 'NIK', 'Nama Pasien', 'Gender', 'Tempat Lahir',
        'Tanggal Lahir', 'Usia Saat Pendaftaran',
        'Alasan Kunjungan', 'Keluhan Pasien', 'Prioritas', 'Tujuan', 'Poliklinik',
        'Kelas Rawat', 'Ruang Rawat', 'Tempat Tidur', 'Asuransi', 'Nama Asuransi', 'No Asuransi',
        'Nama Kontak Darurat', 'No.Kontak Darurat', 'DPJP', 'Status',
        'Dibuat Oleh', 'Dibuat Pada', 'Diperbaharui Oleh', 'Diperbaharui Pada',
    ];
    $columnCount = count($headers);
    $lastColumn = Coordinate::stringFromColumnIndex($columnCount);
    $sheet->fromArray($headers, null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'    => ['bold' => true],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        'fill'    => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E9EEF5']],
    ]);

    $rowNumber = 1;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rowNumber++;
        $hasAssurance = (int)$row['assurance'] === 1;
        $values = [
            (string)($rowNumber - 1),
            (string)$row['EncounterCode'],
            (string)($row['satuSehatCode'] ?? ''),
            patientFormatDateTime($row['registrationDatetime'], 'd/m/Y H:i T'),
            patientCategoryLabel($row['isInfant']),
            (string)$row['noMedicalRecord'],
            (string)($row['motherMedicalRecord'] ?? ''),
            (string)($row['nik'] ?? ''),
            (string)$row['patientName'],
            patientGenderLabel($row['gender']),
            (string)($row['birthPlace'] ?? ''),
            patientFormatDate($row['birthDate']),
            encounterAgeAt($row['birthDate'], $row['registrationDatetime']),
            (string)($row['reasonForVisit'] ?? ''),
            (string)($row['chiefComplaint'] ?? ''),
            encounterPriorityLabel($row['priority']),
            encounterDestinationLabel($row['destination']),
            (string)($row['polyclinicName'] ?? ''),
            (string)($row['inpatientClassName'] ?? ''),
            (string)($row['inpatientRoomName'] ?? ''),
            (string)($row['inpatientBedCode'] ?? ''),
            $hasAssurance ? 'Ya' : 'Tidak (Umum)',
            $hasAssurance ? (string)($row['assuranceName'] ?? '') : '',
            $hasAssurance ? (string)($row['assuranceNumber'] ?? '') : '',
            (string)($row['emergencyContactName'] ?? ''),
            (string)($row['emergencyContactPhone'] ?? ''),
            (string)($row['attenderName'] ?? ''),
            encounterStatusLabel($row['status']) . ' (' . $row['status'] . ')',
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
    for ($columnIndex = 1; $columnIndex <= $columnCount; $columnIndex++) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($columnIndex))->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Kirim file
    $filename = 'Data_Kunjungan_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Encounter export] ' . $exception->getMessage());
    http_response_code(500);
    exit('Unable to generate the export file.');
}
