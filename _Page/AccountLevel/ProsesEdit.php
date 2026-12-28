<?php
/**
 * ProsesEdit.php
 * Memperbarui nama dan deskripsi Level Akses.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
accountLevelRequireAccess('Update Account Level');
accountLevelRequireCsrf();

// ---------- Validasi input ----------
$id = filter_var(accountLevelPost('id_account_level'), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    accountLevelJson(['status' => 'error', 'message' => 'A valid account level ID is required.'], 422);
}

$name = accountLevelPost('level_name');
$description = accountLevelPost('level_description');
$errors = accountLevelValidate($name, $description);
[$featureIds, $featureError] = accountLevelValidateFeatureSelection();
if ($featureError !== null) {
    $errors['id_service_feature'] = $featureError;
}
if ($errors) {
    accountLevelJson([
        'status' => 'error',
        'message' => 'Please correct the highlighted fields.',
        'errors' => $errors,
    ], 422);
}

// ---------- Periksa duplikasi dan perbarui level ----------
try {
    $Conn->beginTransaction();
    // Mengunci daftar level sebelum cek nama untuk mengurangi peluang duplikasi bersamaan.
    $Conn->query('SELECT id_account_level FROM account_level ORDER BY id_account_level FOR UPDATE')
        ->fetchAll(PDO::FETCH_COLUMN);
    $lock = $Conn->prepare(
        'SELECT id_account_level FROM account_level WHERE id_account_level = :id FOR UPDATE'
    );
    $lock->execute([':id' => (int) $id]);
    if (!$lock->fetchColumn()) {
        $Conn->rollBack();
        accountLevelJson(['status' => 'error', 'message' => 'The account level was not found.'], 404);
    }

    $duplicate = $Conn->prepare(
        'SELECT id_account_level FROM account_level '
        . 'WHERE level_name = :name AND id_account_level <> :id LIMIT 1'
    );
    $duplicate->execute([':name' => $name, ':id' => (int) $id]);
    if ($duplicate->fetchColumn() !== false) {
        $Conn->rollBack();
        accountLevelJson([
            'status' => 'error',
            'message' => 'An account level with this name already exists.',
            'errors' => ['level_name' => 'An account level with this name already exists.'],
        ], 409);
    }

    $update = $Conn->prepare(
        'UPDATE account_level SET level_name = :name, level_description = :description '
        . 'WHERE id_account_level = :id'
    );
    $update->execute([
        ':name' => $name,
        ':description' => $description,
        ':id' => (int) $id,
    ]);

    // Hapus referensi yang tidak lagi dipilih, lalu tambahkan pilihan yang belum tercatat.
    $placeholders = implode(',', array_fill(0, count($featureIds), '?'));
    $deleteReferences = $Conn->prepare(
        'DELETE FROM account_level_reference WHERE id_account_level = ? '
        . 'AND id_service_feature NOT IN (' . $placeholders . ')'
    );
    $deleteReferences->execute(array_merge([(int) $id], $featureIds));

    $currentReferences = $Conn->prepare(
        'SELECT id_service_feature FROM account_level_reference WHERE id_account_level = :id'
    );
    $currentReferences->execute([':id' => (int) $id]);
    $currentIds = array_map('intval', $currentReferences->fetchAll(PDO::FETCH_COLUMN));
    $insertReference = $Conn->prepare(
        'INSERT INTO account_level_reference (id_account_level, id_service_feature) '
        . 'VALUES (:id_account_level, :id_service_feature)'
    );
    foreach (array_diff($featureIds, $currentIds) as $featureId) {
        $insertReference->execute([
            ':id_account_level' => (int) $id,
            ':id_service_feature' => (int) $featureId,
        ]);
    }
    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Account Level');
    accountLevelJson(['status' => 'success', 'message' => 'The account level was updated successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }

    error_log('[Account level update] ' . $exception->getMessage());
    accountLevelJson(['status' => 'error', 'message' => 'The account level could not be updated.'], 500);
}
