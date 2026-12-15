<?php
/** ProsesDetailWilayah.php - Mengambil informasi lengkap wilayah. */
require_once __DIR__ . '/Common.php';
$levels = wilayahLevels();
$level = (string) ($_GET['level'] ?? '');
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
if (!isset($levels[$level]) || $id === false || $id < 1) wilayahJson(['status' => 'error', 'message' => 'Parameter tidak valid.'], 400);
wilayahRequireAccess('List ' . $levels[$level]['permission']);
$record = wilayahGetRecord($level, (int) $id);
if (!$record) wilayahJson(['status' => 'error', 'message' => 'Data wilayah tidak ditemukan.'], 404);
$details = [];
foreach (wilayahGetAncestors($level, $record) as $ancestor) $details[] = $ancestor;
$details[] = ['label' => $levels[$level]['label'], 'name' => $record['name'], 'bps' => $record['bps'], 'id' => (int) $id];
wilayahJson(['status' => 'success', 'data' => $details]);
