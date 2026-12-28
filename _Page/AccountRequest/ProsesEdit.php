<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan data permintaan akses pengguna (hanya jika belum diterima).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!accountRequestHasAccess('Update Account')) {
    accountRequestJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id        = filter_var($_POST['id_account_request'] ?? '', FILTER_VALIDATE_INT);
$nik       = accountRequestInput('nik');
$nama      = accountRequestInput('nama');
$kontak    = accountRequestInput('kontak');
$email     = accountRequestInput('email');
$deskripsi = accountRequestInput('deskripsi');

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    accountRequestJson(['status' => 'error', 'message' => 'ID permintaan akses tidak valid.']);
}

if ($nik === '' || $nama === '' || $kontak === '' || $email === '' || $deskripsi === '') {
    accountRequestJson(['status' => 'error', 'message' => 'Semua kolom wajib diisi.']);
}

if (mb_strlen($nik, 'UTF-8') > 255 || mb_strlen($nama, 'UTF-8') > 255 || mb_strlen($email, 'UTF-8') > 255) {
    accountRequestJson(['status' => 'error', 'message' => 'Panjang karakter melebihi batas maksimal (255 karakter).']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    accountRequestJson(['status' => 'error', 'message' => 'Format alamat email tidak valid.']);
}

if (!accountRequestIsValidContact($kontak)) {
    accountRequestJson(['status' => 'error', 'message' => 'Format nomor kontak tidak valid (gunakan 8-15 digit angka, opsional diawali +).']);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    $existing = accountRequestGetRecord((int) $id);
    if (!$existing) {
        $Conn->rollBack();
        accountRequestJson(['status' => 'error', 'message' => 'Data permintaan akses tidak ditemukan.']);
    }

    if (($existing['status'] ?? '') === 'Diterima') {
        $Conn->rollBack();
        accountRequestJson(['status' => 'error', 'message' => 'Permintaan akses yang sudah diterima tidak dapat diubah.']);
    }

    $dupReq = $Conn->prepare(
        'SELECT email, kontak FROM account_request
         WHERE (LOWER(email) = LOWER(:email) OR kontak = :kontak)
         AND id_account_request <> :id
         LIMIT 1'
    );
    $dupReq->execute([
        ':email'  => $email,
        ':kontak' => $kontak,
        ':id'     => (int) $id,
    ]);
    $dupRow = $dupReq->fetch(PDO::FETCH_ASSOC);
    if ($dupRow) {
        $Conn->rollBack();
        if (mb_strtolower((string) $dupRow['email'], 'UTF-8') === mb_strtolower($email, 'UTF-8')) {
            accountRequestJson(['status' => 'error', 'message' => 'Email sudah terdaftar pada permintaan akses lain.']);
        }
        accountRequestJson(['status' => 'error', 'message' => 'Nomor kontak sudah terdaftar pada permintaan akses lain.']);
    }

    $dupAcc = $Conn->prepare('SELECT 1 FROM account WHERE LOWER(email) = LOWER(:email) LIMIT 1');
    $dupAcc->execute([':email' => $email]);
    if ($dupAcc->fetchColumn()) {
        $Conn->rollBack();
        accountRequestJson(['status' => 'error', 'message' => 'Email sudah terdaftar sebagai akun pengguna aktif.']);
    }

    $stmt = $Conn->prepare(
        'UPDATE account_request SET
            nik = :nik,
            nama = :nama,
            kontak = :kontak,
            email = :email,
            deskripsi = :deskripsi,
            update_at = :updateAt
         WHERE id_account_request = :id'
    );
    $stmt->execute([
        ':nik'       => $nik,
        ':nama'      => $nama,
        ':kontak'    => $kontak,
        ':email'     => $email,
        ':deskripsi' => $deskripsi,
        ':updateAt'  => gmdate('Y-m-d H:i:s'),
        ':id'        => (int) $id,
    ]);

    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Account');
    accountRequestJson(['status' => 'success', 'message' => 'Data permintaan akses berhasil diperbarui.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[AccountRequest update] ' . $exception->getMessage());
    accountRequestJson(['status' => 'error', 'message' => 'Gagal memperbarui data permintaan akses.']);
}
