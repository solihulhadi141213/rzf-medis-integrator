<?php
/** ProsesSimpanWilayah.php - Menambah atau memperbarui data wilayah. */
require_once __DIR__ . '/Common.php';
wilayahRequireCsrf();
$levels = wilayahLevels();
$level = wilayahPost('level', 20);
$mode = wilayahPost('mode', 10);
if (!isset($levels[$level]) || !in_array($mode, ['create', 'edit'], true)) {
    wilayahJson(['status' => 'error', 'message' => 'Permintaan data wilayah tidak valid.'], 400);
}
$meta = $levels[$level];
wilayahRequireAccess(($mode === 'create' ? 'Create ' : 'Update ') . $meta['permission']);
$name = wilayahPost('name', $meta['name_limit']);
$bps = wilayahPost('bps', $meta['bps_limit']);
$id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
$parentId = filter_var($_POST['parent_id'] ?? 0, FILTER_VALIDATE_INT);
if ($name === '' || $bps === '' || mb_strlen($name, 'UTF-8') > $meta['name_limit'] || mb_strlen($bps, 'UTF-8') > $meta['bps_limit']) {
    wilayahJson(['status' => 'error', 'message' => 'Nama dan kode BPS wajib diisi sesuai batas kolom.'], 422);
}
if (($mode === 'edit' && ($id === false || $id < 1)) || ($mode === 'create' && $meta['parent'] !== null && ($parentId === false || $parentId < 1))) {
    wilayahJson(['status' => 'error', 'message' => 'ID wilayah tidak valid.'], 422);
}
try {
    $Conn->beginTransaction();
    if ($mode === 'edit') {
        $record = wilayahGetRecord($level, (int) $id);
        if (!$record) {
            $Conn->rollBack();
            wilayahJson(['status' => 'error', 'message' => 'Data wilayah tidak ditemukan.'], 404);
        }
        $duplicateSql = 'SELECT 1 FROM ' . $meta['table'] . ' WHERE ' . $meta['id'] . ' <> :id AND (name = :name OR bps = :bps)';
        if ($meta['parent'] !== null) $duplicateSql .= ' AND ' . $meta['parent'] . ' = :parent_id';
        $duplicate = $Conn->prepare($duplicateSql);
        $duplicateParams = [':id' => (int) $id, ':name' => $name, ':bps' => $bps];
        if ($meta['parent'] !== null) $duplicateParams[':parent_id'] = (int) $record[$meta['parent']];
        $duplicate->execute($duplicateParams);
        if ($duplicate->fetchColumn()) {
            $Conn->rollBack();
            wilayahJson(['status' => 'error', 'message' => 'Nama atau kode BPS sudah digunakan dalam wilayah induk tersebut.'], 409);
        }
        $update = $Conn->prepare('UPDATE ' . $meta['table'] . ' SET name = :name, bps = :bps WHERE ' . $meta['id'] . ' = :id');
        $update->execute([':name' => $name, ':bps' => $bps, ':id' => (int) $id]);
        $message = 'Data wilayah berhasil diperbarui.';
    } else {
        if ($meta['parent'] !== null) {
            $parentLevel = ['city' => 'province', 'district' => 'city', 'village' => 'district'][$level];
            if (!wilayahGetRecord($parentLevel, (int) $parentId)) {
                $Conn->rollBack();
                wilayahJson(['status' => 'error', 'message' => 'Wilayah induk tidak ditemukan.'], 422);
            }
        }
        $duplicateSql = 'SELECT 1 FROM ' . $meta['table'] . ' WHERE (name = :name OR bps = :bps)';
        if ($meta['parent'] !== null) $duplicateSql .= ' AND ' . $meta['parent'] . ' = :parent_id';
        $duplicate = $Conn->prepare($duplicateSql);
        $duplicateParams = [':name' => $name, ':bps' => $bps];
        if ($meta['parent'] !== null) $duplicateParams[':parent_id'] = (int) $parentId;
        $duplicate->execute($duplicateParams);
        if ($duplicate->fetchColumn()) {
            $Conn->rollBack();
            wilayahJson(['status' => 'error', 'message' => 'Nama atau kode BPS sudah digunakan dalam wilayah induk tersebut.'], 409);
        }
        if ($meta['parent'] === null) {
            $insert = $Conn->prepare('INSERT INTO ' . $meta['table'] . ' (name, bps) VALUES (:name, :bps)');
            $insert->execute([':name' => $name, ':bps' => $bps]);
        } else {
            $insert = $Conn->prepare('INSERT INTO ' . $meta['table'] . ' (name, bps, ' . $meta['parent'] . ') VALUES (:name, :bps, :parent_id)');
            $insert->execute([':name' => $name, ':bps' => $bps, ':parent_id' => (int) $parentId]);
        }
        $message = 'Data wilayah berhasil ditambahkan.';
    }
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, ($mode === 'create' ? 'Create ' : 'Update ') . $meta['permission']);
    wilayahJson(['status' => 'success', 'message' => $message]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) $Conn->rollBack();
    error_log('[Wilayah save] ' . $exception->getMessage());
    wilayahJson(['status' => 'error', 'message' => 'Data wilayah gagal disimpan.'], 500);
}
