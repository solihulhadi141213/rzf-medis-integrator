<?php
/**
 * ListWilayah.php
 * Mengambil opsi wilayah bertingkat (provinsi, kab/kota, kecamatan, desa) sesuai induknya.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Create Patient') && !patientHasAccess('Update Patient')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil dan Validasi Input ----------
$level = $_GET['level'] ?? '';
$parentInput = $_GET['parent_id'] ?? '';
if (!is_string($level) || !in_array($level, ['province', 'city', 'district', 'village'], true)) {
    patientJson(['status' => 'error', 'message' => 'Invalid region level.'], 400);
}
$parentId = null;
if ($level !== 'province') {
    $parentId = filter_var($parentInput, FILTER_VALIDATE_INT);
    if ($parentId === false || $parentId < 1) {
        patientJson(['status' => 'error', 'message' => 'A valid parent region is required.'], 400);
    }
}

// ---------- Proses Database ----------
try {
    $rows = patientListRegions($level, $parentId === null ? null : (int)$parentId);
    $data = [];
    foreach ($rows as $row) {
        $data[] = ['id' => (string)$row['id'], 'name' => (string)$row['name']];
    }
    patientJson(['status' => 'success', 'data' => $data]);
} catch (Throwable $exception) {
    error_log('[Patient regions] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to load regions.'], 500);
}
