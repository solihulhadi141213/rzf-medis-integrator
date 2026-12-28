<?php
/**
 * ProsesTambah.php
 * Menambahkan Level Akses setelah validasi nama dan deskripsi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
accountLevelRequireAccess('Create Account Level');
accountLevelRequireCsrf();

// ---------- Validasi input ----------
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

// ---------- Simpan level baru ----------
try {
    $Conn->beginTransaction();

    // Mengunci rentang data saat cek nama karena schema tidak memberi unique index.
    $Conn->query('SELECT id_account_level FROM account_level ORDER BY id_account_level FOR UPDATE')
        ->fetchAll(PDO::FETCH_COLUMN);
    $duplicate = $Conn->prepare(
        'SELECT id_account_level FROM account_level WHERE level_name = :name LIMIT 1'
    );
    $duplicate->execute([':name' => $name]);

    if ($duplicate->fetchColumn() !== false) {
        $Conn->rollBack();
        accountLevelJson([
            'status' => 'error',
            'message' => 'An account level with this name already exists.',
            'errors' => ['level_name' => 'An account level with this name already exists.'],
        ], 409);
    }

    $stmt = $Conn->prepare(
        'INSERT INTO account_level (level_name, level_description) VALUES (:name, :description)'
    );
    $stmt->execute([':name' => $name, ':description' => $description]);
    $id = (int) $Conn->lastInsertId();

    $reference = $Conn->prepare(
        'INSERT INTO account_level_reference (id_account_level, id_service_feature) '
        . 'VALUES (:id_account_level, :id_service_feature)'
    );
    foreach ($featureIds as $featureId) {
        $reference->execute([
            ':id_account_level' => $id,
            ':id_service_feature' => $featureId,
        ]);
    }
    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Account Level');
    accountLevelJson([
        'status' => 'success',
        'message' => 'The account level was created successfully.',
        'data' => ['id_account_level' => $id],
    ], 201);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }

    error_log('[Account level create] ' . $exception->getMessage());
    accountLevelJson(['status' => 'error', 'message' => 'The account level could not be created.'], 500);
}
