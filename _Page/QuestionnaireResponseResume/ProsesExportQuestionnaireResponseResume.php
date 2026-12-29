<?php
/**
 * ProsesExportQuestionnaireResponseResume.php
 * Mengekspor seluruh questionnaire response ke file Excel (.xlsx) dengan dua sheet:
 * - Response : satu baris per pengisian
 * - Jawaban  : satu baris per jawaban (dikaitkan melalui Kode Pengisian)
 * Waktu ditampilkan pada zona waktu pengguna; kode disimpan sebagai teks.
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
if (!questionnaireResponseResumeHasAccess('Export Questionnaire Response')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$responseColumns = [
    'No'                        => null,
    'ID'                        => 'id_questionnaire_response',
    'Kode Pengisian'            => 'QuestionnaireResponseCode',
    'ID Questionnaire Response' => 'SatuSehatCode',
    'No.RM'                     => 'noMedicalRecord',
    'ID IHS Pasien'             => 'patientIhs',
    'Nama Pasien'               => 'patientName',
    'Kode Kunjungan'            => 'EncounterCode',
    'ID Encounter'              => 'encounterIhs',
    'Tgl Kunjungan'             => 'registrationLocal',
    'Tujuan Kunjungan'          => 'destinationLabel',
    'Sumber Kuesioner'          => 'questionnaireSource',
    'Kode Kuesioner'            => 'questionnaireCode',
    'Judul Kuesioner'           => 'questionnaireTitle',
    'URL Kuesioner'             => 'questionnaireUrl',
    'Tenaga Kesehatan'          => 'personelName',
    'ID Practitioner'           => 'id_practitioner',
    'Sumber Jawaban'            => 'sourceTypeLabel',
    'Waktu Pengisian'           => 'authoredLocal',
    'Status'                    => 'statusLabel',
    'Catatan'                   => 'note',
    'Jumlah Jawaban'            => 'answerCount',
    'Dibuat Pada'               => 'createAtLocal',
    'Dibuat Oleh'               => 'createByLabel',
    'Diubah Pada'               => 'updateAtLocal',
    'Diubah Oleh'               => 'updateByLabel',
];
$answerColumns = [
    'No'             => null,
    'Kode Pengisian' => 'QuestionnaireResponseCode',
    'LinkId'         => 'linkId',
    'Pertanyaan'     => 'itemText',
    'Urutan Jawaban' => 'answerIndex',
    'Tipe Nilai'     => 'valueType',
    'Jawaban'        => 'answerText',
    'System'         => 'valueCodingSystem',
    'Kode'           => 'answerCode',
];

// ---------- Header dan isi satu sheet ----------
$writeHeader = static function (Worksheet $sheet, array $columns): string {
    $lastColumn = Coordinate::stringFromColumnIndex(count($columns));
    $sheet->fromArray(array_keys($columns), null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);
    return $lastColumn;
};
$writeRow = static function (Worksheet $sheet, array $columns, array $row, int $rowNumber): void {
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
};
$finishSheet = static function (Worksheet $sheet, int $columnCount, string $lastColumn, int $rowNumber): void {
    if ($rowNumber > 2) {
        $sheet->getStyle('A2:' . $lastColumn . ($rowNumber - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }
    for ($index = 1; $index <= $columnCount; $index++) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setAutoSize(true);
    }
    $sheet->freezePane('A2');
};

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $spreadsheet = new Spreadsheet();

    // Sheet Response
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Response');
    $lastColumn = $writeHeader($sheet, $responseColumns);
    $statuses = questionnaireResponseResumeStatuses();
    $stmt = $Conn->query(questionnaireResponseResumeSelectSql() . ' ORDER BY r.id_questionnaire_response DESC');
    $rowNumber = 2;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['registrationLocal'] = questionnaireResponseResumeFormatDate($row['registrationDatetime']);
        $row['destinationLabel']  = questionnaireResponseResumeDestinationLabel($row['destination']);
        $row['sourceTypeLabel']   = questionnaireResponseResumeSourceTypeLabel($row['sourceType']);
        $row['authoredLocal']     = questionnaireResponseResumeFormatDate($row['authored']);
        $row['statusLabel']       = $statuses[$row['status']] ?? $row['status'];
        $row['createAtLocal']     = questionnaireResponseResumeFormatDate($row['CreateAt']);
        $row['updateAtLocal']     = questionnaireResponseResumeFormatDate($row['UpdateAt']);
        $row['createByLabel']     = questionnaireResponseResumeFormatUser($row['createByName'], $row['CreateBy']);
        $row['updateByLabel']     = questionnaireResponseResumeFormatUser($row['updateByName'], $row['UpdateBy']);
        $writeRow($sheet, $responseColumns, $row, $rowNumber);
        $rowNumber++;
    }
    $finishSheet($sheet, count($responseColumns), $lastColumn, $rowNumber);

    // Sheet Jawaban
    $sheet = $spreadsheet->createSheet();
    $sheet->setTitle('Jawaban');
    $lastColumn = $writeHeader($sheet, $answerColumns);
    $stmt = $Conn->query(
        'SELECT a.*, r.QuestionnaireResponseCode
         FROM questionnaire_response_answer a
         INNER JOIN questionnaire_response r ON r.id_questionnaire_response = a.id_questionnaire_response
         ORDER BY r.id_questionnaire_response DESC, a.id_questionnaire_item ASC, a.answerIndex ASC'
    );
    $rowNumber = 2;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['answerText'] = questionnaireResponseResumeAnswerText($row);
        $row['answerCode'] = $row['valueType'] === 'quantity' ? $row['valueQuantityCode'] : $row['valueCodingCode'];
        $writeRow($sheet, $answerColumns, $row, $rowNumber);
        $rowNumber++;
    }
    $finishSheet($sheet, count($answerColumns), $lastColumn, $rowNumber);
    $spreadsheet->setActiveSheetIndex(0);

    // ---------- Output file Excel ----------
    $filename = 'QuestionnaireResponse_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Questionnaire Response');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
