<?php
/**
 * ProsesTambah.php
 * Menambahkan kode fitur dengan pemeriksaan duplikasi dan transaksi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
featureRequireAccess('Create Kode Fitur');
featureRequireCsrf();

// ---------- Validasi input ----------
$name = featurePost('feature_name', 255);
$category = featurePost('feature_category', 255);
[$description, $descriptionErrors] = featurePostDescription();
$errors = array_merge(featureValidateInput($name, $category, $description), $descriptionErrors);

if ($errors) {
    featureJson([
        'status' => 'error',
        'message' => 'Please correct the highlighted fields.',
        'errors' => $errors,
    ], 422);
}

// ---------- Simpan kode fitur ----------
try {
    $Conn->beginTransaction();

    // Mengunci baris katalog selama cek duplikasi; schema tidak memiliki unique index.
    $Conn->query('SELECT id_service_feature FROM service_feature ORDER BY id_service_feature FOR UPDATE')
        ->fetchAll(PDO::FETCH_COLUMN);
    $duplicate = $Conn->prepare(
        'SELECT id_service_feature FROM service_feature WHERE feature_name = :name LIMIT 1'
    );
    $duplicate->execute([':name' => $name]);

    if ($duplicate->fetchColumn() !== false) {
        $Conn->rollBack();
        featureJson([
            'status' => 'error',
            'message' => 'The feature code already exists.',
            'errors' => ['feature_name' => 'The feature code already exists.'],
        ], 409);
    }

    $stmt = $Conn->prepare(
        'INSERT INTO service_feature (feature_name, feature_category, feature_description) '
        . 'VALUES (:name, :category, :description)'
    );
    $stmt->execute([
        ':name' => $name,
        ':category' => $category,
        ':description' => $description,
    ]);
    $id = (int) $Conn->lastInsertId();
    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Kode Fitur');
    featureJson([
        'status' => 'success',
        'message' => 'The feature code was created successfully.',
        'data' => ['id_service_feature' => $id],
    ], 201);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }

    error_log('[Feature code create] ' . $exception->getMessage());
    featureJson(['status' => 'error', 'message' => 'The feature code could not be created.'], 500);
}
