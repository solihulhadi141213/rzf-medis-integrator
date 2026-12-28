<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan data referensi body site berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!bodySiteHasAccess('Update Body Site')) {
    bodySiteJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id      = filter_var($_POST['id_body_site'] ?? '', FILTER_VALIDATE_INT);
$name    = bodySiteInput('nama_body_site');
$display = bodySiteInput('display_body_site');
$code    = bodySiteInput('kode_body_site');
$system  = bodySiteInput('sistem_body_site');

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    bodySiteJson(['status' => 'error', 'message' => 'ID body site tidak valid.']);
}

if ($name === '') {
    bodySiteJson(['status' => 'error', 'message' => 'Nama body site wajib diisi.']);
}

if (mb_strlen($name, 'UTF-8') > 255 || mb_strlen($display, 'UTF-8') > 255 || mb_strlen($code, 'UTF-8') > 255) {
    bodySiteJson(['status' => 'error', 'message' => 'Panjang data melebihi batas kolom.']);
}

// ---------- Proses Database ----------
try {
    if (!bodySiteGetRecord((int)$id)) {
        bodySiteJson(['status' => 'error', 'message' => 'Data body site tidak ditemukan.']);
    }

    // Cek duplikasi kode body site (kecuali ID yang diedit)
    if ($code !== '') {
        $check = $Conn->prepare('SELECT 1 FROM body_site WHERE body_site_code = :code AND id_body_site <> :id LIMIT 1');
        $check->execute([':code' => $code, ':id' => (int)$id]);
        if ($check->fetchColumn()) {
            bodySiteJson(['status' => 'error', 'message' => 'Kode body site sudah digunakan.']);
        }
    }

    $stmt = $Conn->prepare('UPDATE body_site SET body_site_name = :name, body_site_display = :display, body_site_code = :code, body_site_system = :system, datetime_update = :updated, author_name = :createdByName WHERE id_body_site = :id');
    $stmt->execute([
        ':name'         => $name,
        ':display'      => $display !== '' ? $display : null,
        ':code'         => $code !== '' ? $code : null,
        ':system'       => $system !== '' ? $system : null,
        ':updated'      => gmdate('Y-m-d H:i:s'),
        ':createdByName' => $_SESSION['SessionNama'] ?? null,
        ':id'           => (int)$id,
    ]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Body Site');
    bodySiteJson(['status' => 'success', 'message' => 'Referensi body site berhasil diperbarui.']);
} catch (Throwable $exception) {
    error_log('[BodySite update] ' . $exception->getMessage());
    bodySiteJson(['status' => 'error', 'message' => 'Gagal memperbarui data body site.']);
}
