<?php
/**
 * ProsesExport.php
 * Mengekspor data referensi alergen ke file Excel (.xlsx).
 */

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergenHasAccess('List Allergen')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $stmt = $Conn->query('SELECT allergenCategory, allergenName, allergenCode, allergenDisplay, allergenSystem, createAt FROM allergen ORDER BY allergenName ASC');

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi Alergen');

    // Header kolom
    $sheet->fromArray(['No', 'Kategori', 'Nama Alergen', 'Code', 'Display', 'System', 'Dibuat'], null, 'A1');
    $sheet->getStyle('A1:G1')->applyFromArray([
        'font' => ['bold' => true],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical'   => Alignment::VERTICAL_CENTER,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    $labels = [
        'Food'      => 'Makanan',
        'Medication' => 'Obat',
        'Environment' => 'Lingkungan',
        'Biologic'  => 'Biologis',
    ];

    $number = 2;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $index => $row) {
        $sheet->fromArray([
            $index + 1,
            $labels[$row['allergenCategory']] ?? $row['allergenCategory'],
            $row['allergenName'],
            $row['allergenCode'],
            $row['allergenDisplay'],
            $row['allergenSystem'],
            $row['createAt'],
        ], null, 'A' . $number);

        $sheet->getStyle('A' . $number . ':G' . $number)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $number++;
    }

    // Auto lebar kolom dan freeze header
    foreach (range('A', 'G') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Output file Excel
    $filename = 'Referensi_Alergen_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Allergen');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Allergen export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'Gagal membuat file ekspor.';
}
