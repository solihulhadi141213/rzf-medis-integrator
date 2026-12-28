<?php
/**
 * ProsesExport.php
 * Mengekspor referensi pemeriksaan sesuai filter aktif ke file Excel (.xlsx) dengan 4 sheet:
 * Referensi Pemeriksaan, Kelompok Usia, Coded, dan Range.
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
if (!observationHasAccess('List Observation Reference')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Tulis satu sheet: header tebal, isi teks eksplisit, angka sebagai angka ----------
function observationExportSheet(Worksheet $sheet, string $title, array $columns, iterable $rows, array $numericFields = []): void
{
    $sheet->setTitle($title);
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
            } elseif (in_array($field, $numericFields, true)) {
                $sheet->setCellValue($cell, $row[$field] === null ? null : (float) $row[$field]);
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
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    [$whereSql, $params] = observationBuildFilter($_GET);
    $orderSql = observationBuildOrder($_GET);
    $filterSubquery = 'SELECT o.observationReferenceId FROM observation_reference o' . $whereSql;

    // ---------- Sheet 1: Referensi Pemeriksaan ----------
    $mainStmt = $Conn->prepare(
        'SELECT o.*, creator.name AS createByName, updater.name AS updateByName
         FROM observation_reference o
         LEFT JOIN account creator ON creator.accountId = o.createBy
         LEFT JOIN account updater ON updater.accountId = o.updateBy' . $whereSql . $orderSql
    );
    $mainStmt->execute($params);
    $mainRows = [];
    while ($row = $mainStmt->fetch(PDO::FETCH_ASSOC)) {
        $row['statusLabel']    = (int) $row['status'] === 1 ? 'Active' : 'Deleted';
        $row['allowSexLabel']  = (int) $row['allowSex'] === 1 ? 'Classified' : 'Unclassified';
        $row['allowAgeLabel']  = (int) $row['allowAge'] === 1 ? 'Classified' : 'Unclassified';
        $row['createAtLocal']  = observationFormatDate($row['createAt']);
        $row['updateAtLocal']  = observationFormatDate($row['updateAt']);
        $row['createByLabel']  = observationFormatUser($row['createByName'], $row['createBy']);
        $row['updateByLabel']  = observationFormatUser($row['updateByName'], $row['updateBy']);
        $mainRows[] = $row;
    }

    // ---------- Sheet 2-4: data turunan milik referensi yang terfilter ----------
    $childQuery = static function (string $sql) use ($Conn, $params): array {
        $stmt = $Conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    };
    $ageRows = $childQuery(
        'SELECT a.*, ref.observationName
         FROM observation_reference_age a
         INNER JOIN observation_reference ref ON ref.observationReferenceId = a.observationReferenceId
         WHERE a.observationReferenceId IN (' . $filterSubquery . ')
         ORDER BY a.observationReferenceId DESC, a.observationReferenceAgeId ASC'
    );
    $codedRows = $childQuery(
        'SELECT c.*, ref.observationName, a.ageCategory
         FROM observation_reference_coded c
         INNER JOIN observation_reference ref ON ref.observationReferenceId = c.observationReferenceId
         LEFT JOIN observation_reference_age a ON a.observationReferenceAgeId = c.observationReferenceAgeId
         WHERE c.observationReferenceId IN (' . $filterSubquery . ')
         ORDER BY c.observationReferenceId DESC, c.observationReferenceCodedId ASC'
    );
    $rangeRows = $childQuery(
        'SELECT r.*, ref.observationName, a.ageCategory
         FROM observation_reference_range r
         INNER JOIN observation_reference ref ON ref.observationReferenceId = r.observationReferenceId
         LEFT JOIN observation_reference_age a ON a.observationReferenceAgeId = r.observationReferenceAgeId
         WHERE r.observationReferenceId IN (' . $filterSubquery . ')
         ORDER BY r.observationReferenceId DESC, r.observationResultRangeId ASC'
    );
    foreach ([&$codedRows, &$rangeRows] as &$list) {
        foreach ($list as &$item) {
            $item['normalLabel'] = (int) $item['normalResult'] === 1 ? 'Ya' : 'Tidak';
        }
        unset($item);
    }
    unset($list);

    // ---------- Susun workbook ----------
    $spreadsheet = new Spreadsheet();
    observationExportSheet($spreadsheet->getActiveSheet(), 'Referensi Pemeriksaan', [
        'No'                  => null,
        'ID'                  => 'observationReferenceId',
        'Kategori'            => 'categoryName',
        'Kode Kategori'       => 'categoryCode',
        'Display Kategori'    => 'categoryDisplay',
        'Sistem Kategori'     => 'categorySystem',
        'Nama Pemeriksaan'    => 'observationName',
        'Kode Pemeriksaan'    => 'observationCode',
        'Display Pemeriksaan' => 'observationDisplay',
        'Sistem Pemeriksaan'  => 'observationSystem',
        'Satuan'              => 'unitName',
        'Kode Unit'           => 'unitCode',
        'Display Unit'        => 'unitDisplay',
        'Sistem Unit'         => 'unitSystem',
        'Tipe Hasil'          => 'resultType',
        'Interpretasi'        => 'InterpretationType',
        'Gender'              => 'allowSexLabel',
        'Kelas Usia'          => 'allowAgeLabel',
        'Status'              => 'statusLabel',
        'Dibuat'              => 'createAtLocal',
        'Dibuat Oleh'         => 'createByLabel',
        'Diperbarui'          => 'updateAtLocal',
        'Diperbarui Oleh'     => 'updateByLabel',
    ], $mainRows);

    observationExportSheet($spreadsheet->createSheet(), 'Kelompok Usia', [
        'No'               => null,
        'ID Referensi'     => 'observationReferenceId',
        'Nama Pemeriksaan' => 'observationName',
        'Kategori Usia'    => 'ageCategory',
        'Usia Minimum'     => 'ageMin',
        'Usia Maksimum'    => 'ageMax',
        'Satuan Usia'      => 'ageUnit',
    ], $ageRows, ['ageMin', 'ageMax']);

    observationExportSheet($spreadsheet->createSheet(), 'Coded', [
        'No'               => null,
        'ID Referensi'     => 'observationReferenceId',
        'Nama Pemeriksaan' => 'observationName',
        'Kelompok Usia'    => 'ageCategory',
        'Gender'           => 'groupGender',
        'Nilai'            => 'valueResult',
        'Label'            => 'labelResult',
        'Display'          => 'displayResult',
        'Kode'             => 'codeResult',
        'Sistem'           => 'systemResult',
        'Normal'           => 'normalLabel',
    ], $codedRows);

    observationExportSheet($spreadsheet->createSheet(), 'Range', [
        'No'               => null,
        'ID Referensi'     => 'observationReferenceId',
        'Nama Pemeriksaan' => 'observationName',
        'Kelompok Usia'    => 'ageCategory',
        'Gender'           => 'groupGender',
        'Operator'         => 'rangeOperator',
        'Nilai Minimum'    => 'minValue',
        'Nilai Maksimum'   => 'maxValue',
        'Label'            => 'InterpertationLabel',
        'Display'          => 'InterpertationDisplay',
        'Kode'             => 'InterpertationCode',
        'Sistem'           => 'InterpertationSystem',
        'Kesimpulan'       => 'InterpertationConclusion',
        'Normal'           => 'normalLabel',
    ], $rangeRows, ['minValue', 'maxValue']);
    $spreadsheet->setActiveSheetIndex(0);

    // ---------- Output file Excel ----------
    $filename = 'Referensi_Pemeriksaan_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Observation Reference');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Observation export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
