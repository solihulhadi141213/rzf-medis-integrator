<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan data referensi alergen berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergenHasAccess('Update Allergen')) {
    allergenJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id      = filter_var($_POST['id_alergi_alergen'] ?? '', FILTER_VALIDATE_INT);
$category = allergenInput('kategori_alergen');
$name    = allergenInput('nama_alergen');
$code    = allergenInput('code_alergen');
$display = allergenInput('display_alergen');
$system  = allergenInput('system_alergen');

$allowed = ['Food', 'Medication', 'Environment', 'Biologic'];

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    allergenJson(['status' => 'error', 'message' => 'ID alergen tidak valid.']);
}

if (!in_array($category, $allowed, true) || $name === '') {
    allergenJson(['status' => 'error', 'message' => 'Kategori dan nama alergen wajib diisi dengan benar.']);
}

if (mb_strlen($name, 'UTF-8') > 255 || mb_strlen($code, 'UTF-8') > 20 || mb_strlen($display, 'UTF-8') > 255) {
    allergenJson(['status' => 'error', 'message' => 'Panjang data melebihi batas kolom.']);
}

// ---------- Proses Database ----------
try {
    if (!allergenGetRecord((int)$id)) {
        allergenJson(['status' => 'error', 'message' => 'Data alergen tidak ditemukan.']);
    }

    $check = $Conn->prepare('SELECT 1 FROM allergen WHERE allergenCategory = :category AND allergenName = :name AND AllergenId <> :id LIMIT 1');
    $check->execute([':category' => $category, ':name' => $name, ':id' => (int)$id]);

    if ($check->fetchColumn()) {
        allergenJson(['status' => 'error', 'message' => 'Alergen dengan kategori dan nama tersebut sudah digunakan.']);
    }

    $stmt = $Conn->prepare('UPDATE allergen SET allergenCategory = :category, allergenName = :name, allergenCode = :code, allergenDisplay = :display, allergenSystem = :system, updateAt = :updated, updateBy = :updatedBy WHERE AllergenId = :id');
    $stmt->execute([
        ':category'  => $category,
        ':name'      => $name,
        ':code'      => $code !== '' ? $code : null,
        ':display'   => $display !== '' ? $display : null,
        ':system'    => $system !== '' ? $system : null,
        ':updated'   => gmdate('Y-m-d H:i:s'),
        ':updatedBy' => (int)$SessionIdAkses,
        ':id'        => (int)$id,
    ]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Allergen');
    allergenJson(['status' => 'success', 'message' => 'Referensi alergen berhasil diperbarui.']);
} catch (Throwable $exception) {
    error_log('[Allergen update] ' . $exception->getMessage());
    allergenJson(['status' => 'error', 'message' => 'Gagal memperbarui data alergen.']);
}
