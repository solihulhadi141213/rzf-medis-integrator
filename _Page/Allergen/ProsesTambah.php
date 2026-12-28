<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data referensi alergen baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergenHasAccess('Create Allergen')) {
    allergenJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$category = allergenInput('kategori_alergen');
$name     = allergenInput('nama_alergen');
$code     = allergenInput('code_alergen');
$display  = allergenInput('display_alergen');
$system   = allergenInput('system_alergen');

$allowed = ['Food', 'Medication', 'Environment', 'Biologic'];

// ---------- Validasi Input ----------
if (!in_array($category, $allowed, true) || $name === '') {
    allergenJson(['status' => 'error', 'message' => 'Kategori dan nama alergen wajib diisi dengan benar.']);
}

if (mb_strlen($name, 'UTF-8') > 255 || mb_strlen($code, 'UTF-8') > 20 || mb_strlen($display, 'UTF-8') > 255) {
    allergenJson(['status' => 'error', 'message' => 'Panjang data melebihi batas kolom.']);
}

// ---------- Proses Simpan ----------
try {
    $check = $Conn->prepare('SELECT 1 FROM allergen WHERE allergenCategory = :category AND allergenName = :name LIMIT 1');
    $check->execute([':category' => $category, ':name' => $name]);

    if ($check->fetchColumn()) {
        allergenJson(['status' => 'error', 'message' => 'Alergen dengan kategori dan nama tersebut sudah ada.']);
    }

    $now = gmdate('Y-m-d H:i:s');

    $stmt = $Conn->prepare('INSERT INTO allergen (allergenCategory, allergenName, allergenCode, allergenDisplay, allergenSystem, createAt, updateAt, createBy, updateBy) VALUES (:category, :name, :code, :display, :system, :created, :updated, :createdBy, :updatedBy)');
    $stmt->execute([
        ':category'  => $category,
        ':name'      => $name,
        ':code'      => $code !== '' ? $code : null,
        ':display'   => $display !== '' ? $display : null,
        ':system'    => $system !== '' ? $system : null,
        ':created'   => $now,
        ':updated'   => $now,
        ':createdBy' => (int)$SessionIdAkses,
        ':updatedBy' => (int)$SessionIdAkses,
    ]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Allergen');
    allergenJson(['status' => 'success', 'message' => 'Referensi alergen berhasil ditambahkan.']);
} catch (Throwable $exception) {
    error_log('[Allergen create] ' . $exception->getMessage());
    allergenJson(['status' => 'error', 'message' => 'Gagal menyimpan data alergen.']);
}
