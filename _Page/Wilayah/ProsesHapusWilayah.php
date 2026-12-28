<?php
/** ProsesHapusWilayah.php - Menghapus wilayah dan turunannya sesuai foreign key. */
require_once __DIR__ . '/Common.php';
wilayahRequireCsrf();
$levels = wilayahLevels();
$level = wilayahPost('level', 20);
$id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
if (!isset($levels[$level]) || $id === false || $id < 1) wilayahJson(['status' => 'error', 'message' => 'Parameter tidak valid.'], 400);
wilayahRequireAccess('Delete ' . $levels[$level]['permission']);
try {
    $record = wilayahGetRecord($level, (int) $id);
    if (!$record) wilayahJson(['status' => 'error', 'message' => 'Data wilayah tidak ditemukan.'], 404);
    $stmt = $Conn->prepare('DELETE FROM ' . $levels[$level]['table'] . ' WHERE ' . $levels[$level]['id'] . ' = :id');
    $stmt->execute([':id' => (int) $id]);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete ' . $levels[$level]['permission']);
    wilayahJson(['status' => 'success', 'message' => 'Data wilayah beserta wilayah turunannya berhasil dihapus.']);
} catch (Throwable $exception) {
    error_log('[Wilayah delete] ' . $exception->getMessage());
    wilayahJson(['status' => 'error', 'message' => 'Data wilayah gagal dihapus.'], 500);
}
