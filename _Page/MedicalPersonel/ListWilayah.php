<?php
/**
 * ListWilayah.php
 * Mengambil opsi wilayah sesuai tingkat dan induknya.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('List Medical Personel')) {
    medicalPersonelJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

$level = $_GET['level'] ?? '';
$parentInput = $_GET['parent_id'] ?? '';
if (!is_string($level) || !in_array($level, ['province', 'city', 'district', 'village'], true)) {
    medicalPersonelJson(['status' => 'error', 'message' => 'Invalid region level.'], 400);
}

$parentId = null;
if ($level !== 'province') {
    $parentId = filter_var($parentInput, FILTER_VALIDATE_INT);
    if ($parentId === false || $parentId < 1) {
        medicalPersonelJson(['status' => 'error', 'message' => 'A valid parent region is required.'], 400);
    }
}

try {
    $rows = medicalPersonelListRegions($level, $parentId === null ? null : (int)$parentId);
    foreach ($rows as &$row) {
        $row['id'] = (string)$row['id'];
        $row['name'] = (string)$row['name'];
    }
    unset($row);
    medicalPersonelJson(['status' => 'success', 'data' => $rows]);
} catch (Throwable $exception) {
    error_log('[MedicalPersonel regions] ' . $exception->getMessage());
    medicalPersonelJson(['status' => 'error', 'message' => 'Unable to load regions.'], 500);
}
