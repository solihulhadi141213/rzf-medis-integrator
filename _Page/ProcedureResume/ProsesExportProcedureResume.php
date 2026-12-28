<?php
/**
 * ProsesExportProcedureResume.php
 * Mengekspor seluruh tindakan pasien ke file Excel (.xlsx): sheet "Procedure" (satu baris per tindakan)
 * dan sheet "Performer" (satu baris per performer). Waktu ditampilkan pada zona waktu pengguna.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Export Procedure')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$procedureColumns = [
    'No'                       => null,
    'ID'                       => 'procedureId',
    'No.RM'                    => 'noMedicalRecord',
    'ID IHS Pasien'            => 'patientIhs',
    'Nama Pasien'              => 'patientName',
    'Kode Kunjungan'           => 'EncounterCode',
    'ID Encounter'             => 'encounterIhs',
    'Tgl Kunjungan'            => 'registrationLocal',
    'Tujuan'                   => 'destinationLabel',
    'Mulai'                    => 'startLocal',
    'Selesai'                  => 'endLocal',
    'Status'                   => 'statusLabel',
    'Kategori'                 => 'procedureCategoryName',
    'Tindakan'                 => 'procedureName',
    'Kode Tindakan (SNOMED)'   => 'procedureCode',
    'ICD-9 CM'                 => 'icd9Code',
    'Deskripsi ICD-9 CM'       => 'icd9Description',
    'Lokasi Tubuh'             => 'bodySiteName',
    'Versi Kode Alasan'        => 'resonReference',
    'Kode Alasan'              => 'resonCode',
    'Deskripsi Alasan'         => 'resonDisplay',
    'Kondisi Setelah Tindakan' => 'postProcedure',
    'Jumlah Performer'         => 'performerCount',
    'ID Procedure'             => 'satusehatCode',
    'Dibuat Pada'              => 'createAtLocal',
    'Dibuat Oleh'              => 'createByLabel',
    'Diubah Pada'              => 'updateAtLocal',
    'Diubah Oleh'              => 'updateByLabel',
];
$performerColumns = [
    'No'              => null,
    'ID Tindakan'     => 'procedureId',
    'No.RM'           => 'noMedicalRecord',
    'Nama Pasien'     => 'patientName',
    'Tindakan'        => 'procedureName',
    'Mulai'           => 'startLocal',
    'Tipe'            => 'typeLabel',
    'Nama Performer'  => 'performerName',
    'NIK'             => 'performerNik',
    'ID Practitioner' => 'id_practitioner',
    'Catatan'         => 'performerNote',
];

// ---------- Menulis judul dan baris ke satu sheet ----------
$writeSheet = static function (Worksheet $sheet, array $columns, iterable $rows): void {
    $lastColumn = Coordinate::stringFromColumnIndex(count($columns));
    $sheet->fromArray(array_keys($columns), null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);
    $rowNumber = 2;
    foreach ($rows as $row) {
        $columnIndex = 1;
        foreach ($columns as $field) {
            $cell = Coordinate::stringFromColumnIndex($columnIndex) . $rowNumber;
            if ($field === null) {
                $sheet->setCellValue($cell, $rowNumber - 1);
            } else {
                $sheet->setCellValueExplicit($cell, (string) ($row[$field] ?? ''), DataType::TYPE_STRING);
            }
            $columnIndex++;
        }
        $rowNumber++;
    }
    if ($rowNumber > 2) {
        $sheet->getStyle('A2:' . $lastColumn . ($rowNumber - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }
    for ($index = 1; $index <= count($columns); $index++) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setAutoSize(true);
    }
    $sheet->freezePane('A2');
};

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    // ---------- Sheet 1: tindakan ----------
    $procedureRows = static function () use ($Conn): Generator {
        // Jumlah performer dihitung per tindakan dari hasil SELECT lengkap
        $stmt = $Conn->query(
            'SELECT x.*, (SELECT COUNT(*) FROM procedure_performer pp WHERE pp.procedureId = x.procedureId) AS performerCount
             FROM (' . procedureResumeSelectSql() . ') x ORDER BY x.procedureId DESC'
        );
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $row['registrationLocal'] = procedureResumeFormatDate($row['registrationDatetime']);
            $row['destinationLabel']  = procedureResumeDestinationLabel($row['destination']);
            $row['startLocal']        = procedureResumeFormatDate($row['procedureStart']);
            $row['endLocal']          = empty($row['procedureEnd']) ? '' : procedureResumeFormatDate($row['procedureEnd']);
            $row['statusLabel']       = procedureResumeIsDone($row) ? 'Selesai' : 'Rencana';
            $row['createAtLocal']     = procedureResumeFormatDate($row['createAt']);
            $row['updateAtLocal']     = procedureResumeFormatDate($row['updateAt']);
            $row['createByLabel']     = procedureResumeFormatUser($row['createByName'], $row['createBy']);
            $row['updateByLabel']     = procedureResumeFormatUser($row['updateByName'], $row['updateBy']);
            yield $row;
        }
    };

    // ---------- Sheet 2: performer ----------
    $performerRows = static function () use ($Conn): Generator {
        $stmt = $Conn->query(
            "SELECT pp.*, pe.procedureStart, p.noMedicalRecord, p.name AS patientName, r.procedureName
             FROM procedure_performer pp
             INNER JOIN procedure_encounter pe ON pe.procedureId = pp.procedureId
             INNER JOIN patient p ON p.patientId = pe.patientId
             INNER JOIN procedure_reference r ON r.procedureReferenceId = pe.procedureReferenceId
             ORDER BY pp.procedureId DESC, (pp.performerType = 'Primary') DESC, pp.procedurePerformerId ASC"
        );
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $row['startLocal'] = procedureResumeFormatDate($row['procedureStart']);
            $row['typeLabel']  = procedureResumeLabel(procedureResumePerformerTypes(), $row['performerType']);
            yield $row;
        }
    };

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Procedure');
    $writeSheet($sheet, $procedureColumns, $procedureRows());
    $performerSheet = $spreadsheet->createSheet();
    $performerSheet->setTitle('Performer');
    $writeSheet($performerSheet, $performerColumns, $performerRows());
    $spreadsheet->setActiveSheetIndex(0);

    // ---------- Output file Excel ----------
    $filename = 'Procedure_Resume_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Procedure');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Procedure Resume export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
