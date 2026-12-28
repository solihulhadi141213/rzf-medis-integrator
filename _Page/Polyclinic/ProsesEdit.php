<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan data referensi Poliklinik berdasarkan ID.
 * - ID Location yang sudah ada: diperbarui ke SATUSEHAT jika checkbox update dicentang.
 * - ID Location yang masih kosong: digenerate dari SATUSEHAT jika checkbox generate dicentang.
 * SATUSEHAT dipanggil sebelum database diubah, sehingga kegagalan SATUSEHAT tidak mengubah data lokal.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!polyclinicHasAccess('Update Polyclinic')) {
    polyclinicJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil dan Validasi Input ----------
$id = filter_var($_POST['id_polyclinic'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    polyclinicJson(['status' => 'error', 'message' => 'ID poliklinik tidak valid.']);
}

$data = [
    'code'   => polyclinicInput('kode_poli'),
    'name'   => polyclinicInput('nama_poli'),
    'status' => (int)polyclinicInput('status_poli') === 1 ? 1 : 0,
];
$updateSatuSehat   = polyclinicInput('update_satusehat') === '1';
$generateSatuSehat = polyclinicInput('generate_satusehat') === '1';

$error = polyclinicValidate($data);
if ($error !== null) {
    polyclinicJson(['status' => 'error', 'message' => $error]);
}

try {
    $existing = polyclinicGetRecord((int)$id);
    if (!$existing) {
        polyclinicJson(['status' => 'error', 'message' => 'Data poliklinik tidak ditemukan.']);
    }

    // ---------- Validasi Duplikasi (kecuali data ini sendiri) ----------
    if (polyclinicValueExists('polyclinicCode', $data['code'], (int)$id)) {
        polyclinicJson(['status' => 'error', 'message' => 'Kode poliklinik sudah digunakan.']);
    }
    if (polyclinicValueExists('polyclinicName', $data['name'], (int)$id)) {
        polyclinicJson(['status' => 'error', 'message' => 'Nama poliklinik sudah digunakan.']);
    }

    // ---------- Tentukan ID Location ----------
    $satuSehatCode = (string)($existing['satuSehatCode'] ?? '');
    $hasLocation   = $satuSehatCode !== '';

    if ($hasLocation && $updateSatuSehat) {
        // Perbarui Location yang sudah ada di SATUSEHAT
        $location = polyclinicUpdateLocation($satuSehatCode, $data['code'], $data['name'], $data['status']);
        if ($location['status'] !== 'success') {
            error_log('[Polyclinic update SATUSEHAT] ' . $location['message']);
            polyclinicJson(['status' => 'error', 'message' => $location['message']]);
        }
    } elseif (!$hasLocation && $generateSatuSehat) {
        // Buat Location baru di SATUSEHAT
        $location = polyclinicCreateLocation($data['code'], $data['name'], $data['status']);
        if ($location['status'] !== 'success') {
            error_log('[Polyclinic generate SATUSEHAT] ' . $location['message']);
            polyclinicJson(['status' => 'error', 'message' => $location['message']]);
        }
        $satuSehatCode = $location['id'];

        if (polyclinicValueExists('satuSehatCode', $satuSehatCode, (int)$id)) {
            polyclinicJson(['status' => 'error', 'message' => 'ID Location dari SATUSEHAT sudah digunakan oleh poliklinik lain.']);
        }
    }

    // ---------- Proses Database ----------
    $stmt = $Conn->prepare(
        'UPDATE polyclinic
         SET satuSehatCode = :satuSehatCode, polyclinicCode = :code, polyclinicName = :name,
             polyclinicStatus = :status, updatedBy = :updatedBy, updatedDate = :updatedDate
         WHERE polyclinicId = :id'
    );
    $stmt->execute([
        ':satuSehatCode' => $satuSehatCode !== '' ? $satuSehatCode : null,
        ':code'          => $data['code'],
        ':name'          => $data['name'],
        ':status'        => $data['status'],
        ':updatedBy'     => (int)$SessionIdAkses,
        ':updatedDate'   => gmdate('Y-m-d H:i:s'),
        ':id'            => (int)$id,
    ]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Polyclinic');
    polyclinicJson(['status' => 'success', 'message' => 'Referensi poliklinik berhasil diperbarui.']);
} catch (Throwable $exception) {
    error_log('[Polyclinic update] ' . $exception->getMessage());
    polyclinicJson(['status' => 'error', 'message' => 'Gagal memperbarui data poliklinik.']);
}
