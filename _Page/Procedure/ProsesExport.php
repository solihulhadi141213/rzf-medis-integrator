<?php
/**
 * ProsesExport.php
 * Mengekspor data referensi tindakan (procedure_reference) ke file Excel (.xlsx).
 */

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureHasAccess('List Procedure Reference')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $keyword = trim((string)($_GET['keyword'] ?? ''));
    $keywordBy = (string)($_GET['keyword_by'] ?? '');
    $orderBy = (string)($_GET['OrderBy'] ?? 'procedureReferenceId');
    $direction = strtoupper((string)($_GET['ShortBy'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

    $columns = [
        'procedureReferenceId'      => 'procedureReferenceId',
        'procedureCategoryName'     => 'procedureCategoryName',
        'procedureCategoryCode'     => 'procedureCategoryCode',
        'procedureCategoryDipsplay' => 'procedureCategoryDipsplay',
        'procedureCategorySystem'   => 'procedureCategorySystem',
        'procedureName'             => 'procedureName',
        'procedureCode'             => 'procedureCode',
        'procedureDisplay'          => 'procedureDisplay',
        'procedureSystem'           => 'procedureSystem',
        'bodySiteName'              => 'bodySiteName',
        'bodySiteCode'              => 'bodySiteCode',
        'bodySiteDisplay'           => 'bodySiteDisplay',
        'bodySiteSystem'            => 'bodySiteSystem',
        'icd9Code'                  => 'icd9Code',
        'icd9Description'           => 'icd9Description',
        'status'                    => 'status',
    ];
    $searchFields = ['procedureCategoryName', 'procedureName', 'bodySiteName', 'icd9Description'];
    $orderColumn = $columns[$orderBy] ?? 'procedureReferenceId';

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
        'SELECT procedureReferenceId, procedureCategoryName, procedureCategoryCode, procedureCategoryDipsplay, procedureCategorySystem,
                procedureName, procedureCode, procedureDisplay, procedureSystem,
                bodySiteName, bodySiteCode, bodySiteDisplay, bodySiteSystem,
                icd9Code, icd9Description, status
         FROM procedure_reference' . $whereSql . ' ORDER BY ' . $orderColumn . ' ' . $direction
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalRows = count($rows);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi Tindakan');

    // Header kolom (15 kolom)
    $sheet->fromArray([
        'No',
        'Kategori Pemeriksaan',
        'Kode Kategori',
        'Display Kategori',
        'Sistem Referensi Kategori',
        'Nama Pemeriksaan',
        'Kode Pemeriksaan',
        'Display Pemeriksaan',
        'Sistem Referensi Pemeriksaan',
        'Nama Body Site',
        'Kode Body Site',
        'Display Body Site',
        'Sistem Referensi Body Site',
        'Kode ICD9',
        'Deskripsi ICD9'
    ], null, 'A1');
    $sheet->getStyle('A1:O1')->applyFromArray([
        'font' => ['bold' => true],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    $number = 2;
    foreach ($rows as $index => $row) {
        $statusLabel = $row['status'] === 1 ? 'Active' : 'Inactive';
        $sheet->fromArray([
            $index + 1,
            $row['procedureCategoryName'],
            $row['procedureCategoryCode'] ?: '-',
            $row['procedureCategoryDipsplay'] ?: '-',
            $row['procedureCategorySystem'] ?: '-',
            $row['procedureName'],
            $row['procedureCode'] ?: '-',
            $row['procedureDisplay'] ?: '-',
            $row['procedureSystem'] ?: '-',
            $row['bodySiteName'],
            $row['bodySiteCode'] ?: '-',
            $row['bodySiteDisplay'] ?: '-',
            $row['bodySiteSystem'] ?: '-',
            $row['icd9Code'] ?: '-',
            $row['icd9Description'] ?: '-',
        ], null, 'A' . $number);

        $sheet->getStyle('A' . $number . ':O' . $number)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $number++;
    }

    // Auto lebar kolom dan freeze header
    foreach (range('A', 'O') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Output file Excel
    $filename = 'Referensi_Tindakan_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Procedure Reference');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Procedure export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'Gagal membuat file ekspor.';
}