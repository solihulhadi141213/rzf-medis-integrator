<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data referensi Poliklinik baru.
 * Jika checkbox generate SATUSEHAT dicentang, Location dibuat di SATUSEHAT terlebih dahulu.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!polyclinicHasAccess('Create Polyclinic')) {
    polyclinicJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil dan Validasi Input ----------
$data = [
    'code'   => polyclinicInput('kode_poli'),
    'name'   => polyclinicInput('nama_poli'),
    'status' => (int)polyclinicInput('status_poli') === 1 ? 1 : 0,
];
$generateSatuSehat = polyclinicInput('generate_satusehat') === '1';
$manualLocationId  = polyclinicInput('id_location');

$error = polyclinicValidate($data);
if ($error !== null) {
    polyclinicJson(['status' => 'error', 'message' => $error]);
}

// ---------- Validasi Duplikasi (sebelum memanggil SATUSEHAT) ----------
if (polyclinicValueExists('polyclinicCode', $data['code'])) {
    polyclinicJson(['status' => 'error', 'message' => 'Kode poliklinik sudah digunakan.']);
}
if (polyclinicValueExists('polyclinicName', $data['name'])) {
    polyclinicJson(['status' => 'error', 'message' => 'Nama poliklinik sudah digunakan.']);
}
if (!$generateSatuSehat && $manualLocationId !== '' && polyclinicValueExists('satuSehatCode', $manualLocationId)) {
    polyclinicJson(['status' => 'error', 'message' => 'ID Location sudah digunakan oleh poliklinik lain.']);
}

// ---------- Tentukan ID Location ----------
$satuSehatCode = $manualLocationId;
if ($generateSatuSehat) {
    $location = polyclinicCreateLocation($data['code'], $data['name'], $data['status']);
    if ($location['status'] !== 'success') {
        error_log('[Polyclinic create SATUSEHAT] ' . $location['message']);
        polyclinicJson(['status' => 'error', 'message' => $location['message']]);
    }
    $satuSehatCode = $location['id'];

    if (polyclinicValueExists('satuSehatCode', $satuSehatCode)) {
        polyclinicJson(['status' => 'error', 'message' => 'ID Location dari SATUSEHAT sudah digunakan oleh poliklinik lain.']);
    }
}

// ---------- Proses Simpan ----------
try {
    $now = gmdate('Y-m-d H:i:s');
    $stmt = $Conn->prepare(
        'INSERT INTO polyclinic (satuSehatCode, polyclinicCode, polyclinicName, polyclinicStatus, createdBy, createdDate, updatedBy, updatedDate)
         VALUES (:satuSehatCode, :code, :name, :status, :createdBy, :createdDate, :updatedBy, :updatedDate)'
    );
    $stmt->execute([
        ':satuSehatCode' => $satuSehatCode !== '' ? $satuSehatCode : null,
        ':code'          => $data['code'],
        ':name'          => $data['name'],
        ':status'        => $data['status'],
        ':createdBy'     => (int)$SessionIdAkses,
        ':createdDate'   => $now,
        ':updatedBy'     => (int)$SessionIdAkses,
        ':updatedDate'   => $now,
    ]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Polyclinic');
    polyclinicJson(['status' => 'success', 'message' => 'Referensi poliklinik berhasil ditambahkan.']);
} catch (Throwable $exception) {
    error_log('[Polyclinic create] ' . $exception->getMessage());
    polyclinicJson(['status' => 'error', 'message' => 'Gagal menyimpan data poliklinik.']);
}
