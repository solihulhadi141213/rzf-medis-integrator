<?php
/**
 * ProsesKeputusan.php
 * Memproses penerimaan atau penolakan permintaan akses pengguna serta pengiriman email notifikasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!accountRequestHasAccess('Create Account') && !accountRequestHasAccess('Update Account')) {
    accountRequestJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id         = filter_var($_POST['id_account_request'] ?? '', FILTER_VALIDATE_INT);
$decision   = accountRequestInput('status');
$keterangan = accountRequestInput('keterangan');
$levelId    = filter_var($_POST['id_account_level'] ?? '', FILTER_VALIDATE_INT);

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    accountRequestJson(['status' => 'error', 'message' => 'ID permintaan akses tidak valid.']);
}

if (!in_array($decision, ['Diterima', 'Ditolak'], true)) {
    accountRequestJson(['status' => 'error', 'message' => 'Pilih keputusan Diterima atau Ditolak.']);
}

if ($decision === 'Diterima' && (!$levelId || $levelId < 1)) {
    accountRequestJson(['status' => 'error', 'message' => 'Level akses wajib dipilih jika permintaan diterima.']);
}

if ($decision === 'Ditolak' && $keterangan === '') {
    accountRequestJson(['status' => 'error', 'message' => 'Alasan penolakan wajib diisi jika permintaan ditolak.']);
}

// ---------- Proses Database ----------
$now = gmdate('Y-m-d H:i:s');

try {
    $Conn->beginTransaction();

    $lockStmt = $Conn->prepare('SELECT * FROM account_request WHERE id_account_request = :id LIMIT 1 FOR UPDATE');
    $lockStmt->execute([':id' => (int) $id]);
    $request = $lockStmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) {
        $Conn->rollBack();
        accountRequestJson(['status' => 'error', 'message' => 'Data permintaan akses tidak ditemukan.']);
    }

    if (($request['status'] ?? '') === 'Diterima') {
        $Conn->rollBack();
        accountRequestJson(['status' => 'error', 'message' => 'Permintaan akses yang sudah diterima tidak dapat diproses ulang.']);
    }

    $nama  = (string) $request['nama'];
    $email = (string) $request['email'];

    if ($decision === 'Ditolak') {
        $updateStmt = $Conn->prepare(
            'UPDATE account_request
             SET status = :status, keterangan = :keterangan, update_at = :updateAt
             WHERE id_account_request = :id'
        );
        $updateStmt->execute([
            ':status'     => 'Ditolak',
            ':keterangan' => $keterangan,
            ':updateAt'   => $now,
            ':id'         => (int) $id,
        ]);

        $Conn->commit();

        $emailBody = '<p>Kepada YTH ' . accountRequestEscape($nama) . '</p>'
            . '<p>Mohon maaf, bahwa permintaan akses anda pada saat ini <b>DITOLAK</b>.</p>'
            . '<p>Alasan penolakan : ' . nl2br(accountRequestEscape($keterangan)) . '</p>';

        $mailResult = accountRequestSendEmail(
            'Pemberitahuan Penolakan Pengajuan Akses',
            $email,
            $nama,
            $emailBody
        );

        $message = $mailResult['success']
            ? 'Permintaan akses ditolak dan notifikasi email berhasil dikirim.'
            : 'Permintaan akses ditolak, namun email gagal dikirim (' . $mailResult['message'] . ').';

        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Account');
        accountRequestJson(['status' => 'success', 'message' => $message]);
    }

    // Keputusan Diterima: pastikan level akses valid dan email belum terdaftar di tabel account.
    $checkLevel = $Conn->prepare('SELECT 1 FROM account_level WHERE id_account_level = :levelId LIMIT 1');
    $checkLevel->execute([':levelId' => (int) $levelId]);
    if (!$checkLevel->fetchColumn()) {
        $Conn->rollBack();
        accountRequestJson(['status' => 'error', 'message' => 'Level akses yang dipilih tidak ditemukan.']);
    }

    $checkAccount = $Conn->prepare('SELECT 1 FROM account WHERE LOWER(email) = LOWER(:email) LIMIT 1');
    $checkAccount->execute([':email' => $email]);
    if ($checkAccount->fetchColumn()) {
        $Conn->rollBack();
        accountRequestJson(['status' => 'error', 'message' => 'Email sudah terdaftar pada tabel akun pengguna.']);
    }

    $plainPassword  = accountRequestGeneratePassword(12);
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
    $phone          = mb_substr((string) ($request['kontak'] ?? ''), 0, 15, 'UTF-8');
    $actorId        = !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;

    $updateReq = $Conn->prepare(
        'UPDATE account_request
         SET status = :status, keterangan = NULL, update_at = :updateAt
         WHERE id_account_request = :id'
    );
    $updateReq->execute([
        ':status'   => 'Diterima',
        ':updateAt' => $now,
        ':id'       => (int) $id,
    ]);

    $insertAcc = $Conn->prepare(
        'INSERT INTO account
        (id_account_request, id_account_level, name, email, phone, password, status, createdBy, createdDate, updatedBy, updatedDate)
        VALUES (:reqId, :levelId, :name, :email, :phone, :password, :status, :createdBy, :createdDate, :updatedBy, :updatedDate)'
    );
    $insertAcc->bindValue(':reqId', (int) $id, PDO::PARAM_INT);
    $insertAcc->bindValue(':levelId', (int) $levelId, PDO::PARAM_INT);
    $insertAcc->bindValue(':name', $nama, PDO::PARAM_STR);
    $insertAcc->bindValue(':email', $email, PDO::PARAM_STR);
    $insertAcc->bindValue(':phone', $phone !== '' ? $phone : null, $phone !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
    $insertAcc->bindValue(':password', $hashedPassword, PDO::PARAM_STR);
    $insertAcc->bindValue(':status', '1', PDO::PARAM_STR);
    $insertAcc->bindValue(':createdBy', $actorId, $actorId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $insertAcc->bindValue(':createdDate', $now, PDO::PARAM_STR);
    $insertAcc->bindValue(':updatedBy', $actorId, $actorId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $insertAcc->bindValue(':updatedDate', $now, PDO::PARAM_STR);
    $insertAcc->execute();

    $newAccountId = (int) $Conn->lastInsertId();

    $copyPermissions = $Conn->prepare(
        'INSERT INTO account_permission (accountId, id_service_feature)
         SELECT :account_id, selected_features.id_service_feature
         FROM (
             SELECT DISTINCT id_service_feature
             FROM account_level_reference
             WHERE id_account_level = :level_id
         ) AS selected_features'
    );
    $copyPermissions->execute([
        ':account_id' => $newAccountId,
        ':level_id'   => (int) $levelId,
    ]);

    $Conn->commit();

    $emailBody = '<p>Kepada YTH ' . accountRequestEscape($nama) . '</p>'
        . '<p>Pengajuan akses anda telah <b>DITERIMA</b></p>'
        . '<p>Berikut ini rincian akses anda :<br>'
        . 'Email : ' . accountRequestEscape($email) . '<br>'
        . 'Password : ' . accountRequestEscape($plainPassword) . '</p>'
        . '<p>Setelah login pertama kali, silahkan ganti password anda dengan karakter yang mudah diingat.</p>';

    $mailResult = accountRequestSendEmail(
        'Pemberitahuan Penerimaan Pengajuan Akses',
        $email,
        $nama,
        $emailBody
    );

    $message = $mailResult['success']
        ? 'Permintaan akses diterima, akun berhasil dibuat, dan rincian akses telah dikirim ke email.'
        : 'Permintaan akses diterima dan akun berhasil dibuat, namun email gagal dikirim (' . $mailResult['message'] . ').';

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Account');
    accountRequestJson(['status' => 'success', 'message' => $message]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[AccountRequest decision] ' . $exception->getMessage());
    accountRequestJson(['status' => 'error', 'message' => 'Gagal memproses keputusan permintaan akses.']);
}
