<?php
/** TemplateWilayah.php - Mengunduh template import wilayah. */
require_once __DIR__ . '/Common.php';
wilayahRequireAccess('Import Region');
require_once __DIR__ . '/../../vendor/autoload.php';
$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Wilayah');
$sheet->fromArray(['No', 'Provinsi', 'BPS Provinsi', 'Kabupaten', 'BPS Kabupaten', 'Kecamatan', 'BPS Kecamatan', 'Desa', 'BPS Desa'], null, 'A1');
foreach (range('A', 'I') as $column) $sheet->getColumnDimension($column)->setAutoSize(true);
$sheet->getStyle('C:C')->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);
$sheet->getStyle('E:E')->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);
$sheet->getStyle('G:G')->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);
$sheet->getStyle('I:I')->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="template-import-wilayah.xlsx"');
header('Cache-Control: max-age=0, no-store');
(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
exit;
