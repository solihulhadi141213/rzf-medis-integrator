<?php
// Migrasi hanya dapat dijalankan melalui CLI untuk menghindari eksekusi dari web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . '_Config' . DIRECTORY_SEPARATOR . 'Connection.php';

// Petakan nama kolom lama ke nama yang telah diperbaiki pada schema.sql.
$columnRenames = [
    'creatAt' => 'createAt',
    'creatBy' => 'createBy',
    'datetime_creat' => 'datetime_create',
];

$columnQuery = $Conn->prepare(
    'SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()'
);
$columnQuery->execute();
$columnsByTable = [];

foreach ($columnQuery->fetchAll() as $column) {
    $columnsByTable[$column['TABLE_NAME']][$column['COLUMN_NAME']] = true;
}

// Validasi semua konflik terlebih dahulu agar migrasi tidak berhenti di tengah jalan.
foreach ($columnsByTable as $tableName => $columns) {
    foreach ($columnRenames as $oldName => $newName) {
        if (isset($columns[$oldName]) && isset($columns[$newName])) {
            throw new RuntimeException("Kolom {$tableName}.{$oldName} dan {$newName} ditemukan bersamaan; migrasi dihentikan.");
        }
    }
}

// Ganti nama kolom tanpa mengubah isi baris atau menghapus tabel.
foreach ($columnsByTable as $tableName => $columns) {
    foreach ($columnRenames as $oldName => $newName) {
        if (!isset($columns[$oldName])) {
            continue;
        }

        $Conn->exec(
            sprintf(
                'ALTER TABLE `%s` RENAME COLUMN `%s` TO `%s`',
                $tableName,
                $oldName,
                $newName
            )
        );
        fwrite(STDOUT, "Kolom {$tableName}.{$oldName} diubah menjadi {$newName}.\n");
    }
}

// Perbarui kode fitur lama yang tersimpan pada tabel referensi.
$featureUpdate = $Conn->prepare(
    "UPDATE service_feature SET feature_name = CONCAT('create_', SUBSTRING(feature_name, 7)) WHERE LEFT(feature_name, 6) = 'creat_'"
);
$featureUpdate->execute();

fwrite(STDOUT, "Migrasi istilah creat menjadi create selesai. Baris fitur diperbarui: {$featureUpdate->rowCount()}.\n");
