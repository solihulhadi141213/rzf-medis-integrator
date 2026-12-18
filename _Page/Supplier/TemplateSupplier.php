<?php
/**
 * TemplateSupplier.php
 * Mengunduh file template Excel kosong untuk impor data master supplier.
 */

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!supplierHasAccess('List Supplier')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ---------- Proses Template ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Template Supplier');

    // Header kolom template (siap diisi, tanpa baris contoh).
    $sheet->fromArray(
        [
            'Nama Perusahaan',
            'No Kontak Perusahaan',
            'Email Perusahaan',
            'Alamat Operasional',
            'Nama Lengkap PIC',
            'No Kontak PIC',
            'Nama Bank',
            'No. Rekening',
        ],
        null,
        'A1'
    );
    $sheet->getStyle('A1:H1')->applyFromArray([
        'font' => ['bold' => true],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical'   => Alignment::VERTICAL_CENTER,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    // Auto lebar kolom dan freeze header.
    foreach (range('A', 'H') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Output file Excel
    $filename = 'Template_Supplier_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Supplier template] ' . $exception->getMessage());
    http_response_code(500);
    echo 'Gagal membuat file template.';
}
