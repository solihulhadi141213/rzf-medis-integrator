<?php
/**
 * ProsesExport.php
 * Mengekspor data referensi body site ke file Excel (.xlsx).
 */

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!bodySiteHasAccess('List Body Site')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $keyword = trim((string)($_GET['keyword'] ?? ''));
    $keywordBy = (string)($_GET['keyword_by'] ?? '');
    $orderBy = (string)($_GET['OrderBy'] ?? 'datetime_create');
    $direction = strtoupper((string)($_GET['ShortBy'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

    $columns = [
        'id_body_site' => 'id_body_site',
        'body_site_name' => 'body_site_name',
        'body_site_display' => 'body_site_display',
        'body_site_code' => 'body_site_code',
        'body_site_system' => 'body_site_system',
        'datetime_create' => 'datetime_create',
    ];
    $searchFields = ['body_site_name', 'body_site_display', 'body_site_code', 'body_site_system'];
    $orderColumn = $columns[$orderBy] ?? 'id_body_site';

    $where = [];
    $params = [];
    if ($keyword !== '') {
        if ($keywordBy !== '' && isset($columns[$keywordBy]) && in_array($keywordBy, $searchFields, true)) {
            $where[] = 'LOWER(' . $columns[$keywordBy] . ') LIKE :keyword';
            $params[':keyword'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        } else {
            $parts = [];
            foreach ($searchFields as $index => $field) {
                $name = ':search' . $index;
                $parts[] = "LOWER(COALESCE($field, '')) LIKE $name";
                $params[$name] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $stmt = $Conn->prepare(
        'SELECT id_body_site, body_site_name, body_site_display, body_site_code, body_site_system, datetime_create
         FROM body_site' . $whereSql . ' ORDER BY ' . $orderColumn . ' ' . $direction
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalRows = count($rows);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi Body Site');

    // Header kolom
    $sheet->fromArray(['No', 'Nama Body Site', 'Nama Tampilan', 'Kode Body Site', 'Sistem Sumber', 'Dibuat'], null, 'A1');
    $sheet->getStyle('A1:F1')->applyFromArray([
        'font' => ['bold' => true],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    $number = 2;
    foreach ($rows as $index => $row) {
        $sheet->fromArray([
            $index + 1,
            $row['body_site_name'],
            $row['body_site_display'] ?: '-',
            $row['body_site_code'] ?: '-',
            $row['body_site_system'] ?: '-',
            $row['datetime_create'],
        ], null, 'A' . $number);

        $sheet->getStyle('A' . $number . ':F' . $number)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $number++;
    }

    // Auto lebar kolom dan freeze header
    foreach (range('A', 'F') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Output file Excel
    $filename = 'Referensi_BodySite_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Body Site');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[BodySite export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'Gagal membuat file ekspor.';
}
