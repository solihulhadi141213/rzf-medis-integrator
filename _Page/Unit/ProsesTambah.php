<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data referensi Unit/Satuan baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!unitHasAccess('Create Unit Reference')) {
    unitJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil dan Validasi Input ----------
$data = [
    'name'    => unitInput('nama_unit'),
    'display' => unitInput('display_unit'),
    'code'    => unitInput('kode_unit'),
    'system'  => unitInput('sistem_unit'),
];

$error = unitValidate($data);
if ($error !== null) {
    unitJson(['status' => 'error', 'message' => $error]);
}

// ---------- Validasi Duplikasi Display ----------
if (unitDisplayExists($data['display'])) {
    unitJson(['status' => 'error', 'message' => 'Display unit/satuan sudah digunakan.']);
}

// ---------- Proses Simpan ----------
try {
    // Metadata pembuatan: waktu UTC dan ID akun pengguna yang login
    $stmt = $Conn->prepare('INSERT INTO unit_reference (unitName, unitDisplay, unitCode, unitSystem, CreateAt, CreateBy) VALUES (:name, :display, :code, :system, :createAt, :createBy)');
    $stmt->execute([
        ':name'     => $data['name'],
        ':display'  => $data['display'],
        ':code'     => $data['code'],
        ':system'   => $data['system'],
        ':createAt' => gmdate('Y-m-d H:i:s'),
        ':createBy' => (int)$SessionIdAkses,
    ]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Unit Reference');
    unitJson(['status' => 'success', 'message' => 'Referensi unit/satuan berhasil ditambahkan.']);
} catch (Throwable $exception) {
    error_log('[Unit create] ' . $exception->getMessage());
    unitJson(['status' => 'error', 'message' => 'Gagal menyimpan data unit/satuan.']);
}
