<?php
/**
 * ProsesExportQuestionnaireReference.php
 * Mengekspor seluruh kuesioner ke file Excel (.xlsx) dengan 3 sheet: Kuesioner, Pertanyaan, dan Pilihan.
 * Kolom awal tiap sheet sama dengan template import (kolom Kunci berisi kode kuesioner), sehingga file hasil
 * ekspor dapat dipakai sebagai acuan import. Waktu ditampilkan pada zona waktu pengguna.
 */

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireReferenceHasAccess('Export Questionnaire Reference')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Tulis satu sheet: header + baris (semua sel teks kecuali bilangan bulat) ----------
function questionnaireReferenceExportSheet(Worksheet $sheet, string $title, array $headers, array $rows): void
{
    $sheet->setTitle($title);
    $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
    $sheet->fromArray($headers, null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);
    $rowNumber = 2;
    foreach ($rows as $values) {
        foreach (array_values($values) as $columnIndex => $value) {
            $sheet->setCellValueExplicit(
                \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1) . $rowNumber,
                $value ?? '',
                is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING
            );
        }
        $rowNumber++;
    }
    if ($rowNumber > 2) {
        $sheet->getStyle('A2:' . $lastColumn . ($rowNumber - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }
    for ($column = 1; $column <= count($headers); $column++) {
        $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column))->setAutoSize(true);
    }
    $sheet->freezePane('A2');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $questionnaires = $Conn->query(questionnaireReferenceSelectSql() . ' ORDER BY q.id_questionnaire DESC')->fetchAll(PDO::FETCH_ASSOC);
    $items = $Conn->query(
        'SELECT i.*, q.questionnaireCode, p.linkId AS parentLinkId
         FROM questionnaire_item i
         INNER JOIN questionnaire q ON q.id_questionnaire = i.id_questionnaire
         LEFT JOIN questionnaire_item p ON p.id_questionnaire_item = i.parent_item_id
         ORDER BY q.id_questionnaire DESC, i.sortOrder ASC, i.id_questionnaire_item ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
    $options = $Conn->query(
        'SELECT o.*, i.linkId, q.questionnaireCode
         FROM questionnaire_item_option o
         INNER JOIN questionnaire_item i ON i.id_questionnaire_item = o.id_questionnaire_item
         INNER JOIN questionnaire q ON q.id_questionnaire = i.id_questionnaire
         ORDER BY q.id_questionnaire DESC, i.sortOrder ASC, i.id_questionnaire_item ASC, o.sortOrder ASC, o.id_questionnaire_item_option ASC'
    )->fetchAll(PDO::FETCH_ASSOC);

    $headers = questionnaireReferenceImportSheets();
    $spreadsheet = new Spreadsheet();

    // ---------- Sheet Kuesioner (+ metadata) ----------
    $rows = [];
    foreach ($questionnaires as $row) {
        $rows[] = [
            (string) $row['questionnaireCode'], (string) $row['questionnaireSource'], (string) $row['questionnaireCode'],
            (string) ($row['questionnaireUrl'] ?? ''), (string) $row['questionnaireTitle'], (string) ($row['questionnaireVersion'] ?? ''),
            (string) ($row['description'] ?? ''), (string) $row['status'],
            (int) $row['id_questionnaire'], (int) $row['itemCount'],
            questionnaireReferenceFormatDate($row['CreateAt']), questionnaireReferenceFormatUser($row['createByName']),
            questionnaireReferenceFormatDate($row['UpdateAt']), questionnaireReferenceFormatUser($row['updateByName']),
        ];
    }
    questionnaireReferenceExportSheet(
        $spreadsheet->getActiveSheet(),
        'Kuesioner',
        array_merge($headers['Kuesioner'], ['ID', 'Jumlah Pertanyaan', 'Dibuat Pada', 'Dibuat Oleh', 'Diperbarui Pada', 'Diperbarui Oleh']),
        $rows
    );

    // ---------- Sheet Pertanyaan ----------
    $rows = [];
    foreach ($items as $row) {
        $rows[] = [
            (string) $row['questionnaireCode'], (string) $row['linkId'], (string) ($row['parentLinkId'] ?? ''), (string) $row['itemText'],
            (string) $row['itemType'], (int) $row['isRequired'] === 1 ? 'Ya' : 'Tidak', (int) $row['isRepeats'] === 1 ? 'Ya' : 'Tidak',
            $row['maxLength'] !== null ? (int) $row['maxLength'] : '', (string) ($row['referenceResource'] ?? ''),
            (string) ($row['quantityUnit'] ?? ''), (string) ($row['quantityUnitCode'] ?? ''), (string) ($row['quantityUnitSystem'] ?? ''),
            (int) $row['sortOrder'],
        ];
    }
    questionnaireReferenceExportSheet($spreadsheet->createSheet(), 'Pertanyaan', $headers['Pertanyaan'], $rows);

    // ---------- Sheet Pilihan ----------
    $rows = [];
    foreach ($options as $row) {
        $rows[] = [
            (string) $row['questionnaireCode'], (string) $row['linkId'], (string) ($row['optionSystem'] ?? ''), (string) $row['optionCode'],
            (string) $row['optionDisplay'], (string) ($row['optionLabel'] ?? ''), (int) $row['sortOrder'],
        ];
    }
    questionnaireReferenceExportSheet($spreadsheet->createSheet(), 'Pilihan', $headers['Pilihan'], $rows);
    $spreadsheet->setActiveSheetIndex(0);

    // ---------- Output ----------
    $filename = 'Referensi_Kuesioner_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Questionnaire Reference');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[QuestionnaireReference export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
