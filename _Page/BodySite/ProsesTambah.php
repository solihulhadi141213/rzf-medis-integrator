<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data referensi body site baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!bodySiteHasAccess('Create Body Site')) {
    bodySiteJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$name     = bodySiteInput('nama_body_site');
$display  = bodySiteInput('display_body_site');
$code     = bodySiteInput('kode_body_site');
$system   = bodySiteInput('sistem_body_site');

// ---------- Validasi Input ----------
if ($name === '') {
    bodySiteJson(['status' => 'error', 'message' => 'Nama body site wajib diisi.']);
}

if (mb_strlen($name, 'UTF-8') > 255 || mb_strlen($display, 'UTF-8') > 255 || mb_strlen($code, 'UTF-8') > 255) {
    bodySiteJson(['status' => 'error', 'message' => 'Panjang data melebihi batas kolom.']);
}

// Cek duplikasi kode body site
if ($code !== '') {
    $check = $Conn->prepare('SELECT 1 FROM body_site WHERE body_site_code = :code LIMIT 1');
    $check->execute([':code' => $code]);
    if ($check->fetchColumn()) {
        bodySiteJson(['status' => 'error', 'message' => 'Kode body site sudah digunakan.']);
    }
}

// ---------- Proses Simpan ----------
try {
    $now = gmdate('Y-m-d H:i:s');

    $stmt = $Conn->prepare('INSERT INTO body_site (body_site_name, body_site_display, body_site_code, body_site_system, datetime_create, datetime_update, author_id, author_name) VALUES (:name, :display, :code, :system, :created, :updated, :createdBy, :createdByName)');
    $stmt->execute([
        ':name'          => $name,
        ':display'       => $display !== '' ? $display : null,
        ':code'          => $code !== '' ? $code : null,
        ':system'        => $system !== '' ? $system : null,
        ':created'       => $now,
        ':updated'       => $now,
        ':createdBy'     => (int)$SessionIdAkses,
        ':createdByName' => $_SESSION['SessionNama'] ?? null,
    ]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Body Site');
    bodySiteJson(['status' => 'success', 'message' => 'Referensi body site berhasil ditambahkan.']);
} catch (Throwable $exception) {
    error_log('[BodySite create] ' . $exception->getMessage());
    bodySiteJson(['status' => 'error', 'message' => 'Gagal menyimpan data body site.']);
}
