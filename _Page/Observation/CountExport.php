<?php
/**
 * CountExport.php
 * Mengembalikan jumlah data referensi pemeriksaan sesuai filter aktif untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('List Observation Reference')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    [$whereSql, $params] = observationBuildFilter($_POST);
    $stmt = $Conn->prepare('SELECT COUNT(*) FROM observation_reference o' . $whereSql);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    observationJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Observation count export] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
