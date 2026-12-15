<?php
/** InfoExportWilayah.php - Menghitung jumlah data desa untuk modal export. */
require_once __DIR__ . '/Common.php';
wilayahRequireAccess('Export Region');
$count = (int) $Conn->query('SELECT COUNT(*) FROM region_village')->fetchColumn();
wilayahJson(['status' => 'success', 'count' => $count]);
