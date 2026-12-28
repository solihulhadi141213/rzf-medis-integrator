<?php
/**
 * ProsesKirimImunisasi.php
 * Mengirim imunisasi yang belum memiliki ID Immunization ke SATUSEHAT (POST resource Immunization).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiHasAccess('Edit Imunisasi')) {
    imunisasiJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
imunisasiRequireCsrf();

// ---------- Ambil Input ----------
$recordId = imunisasiPostId('id_imunisasi');
if ($recordId < 1) {
    imunisasiJson(['status' => 'error', 'message' => 'The immunization ID is invalid.'], 422);
}

// ---------- Peran tenaga medis dan kategori imunisasi (hanya untuk pengiriman, tidak disimpan) ----------
try {
    $sendOptions = imunisasiSendOptions();
} catch (InvalidArgumentException $exception) {
    imunisasiJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Kunci pengiriman agar tidak terkirim ganda oleh dua pengguna bersamaan ----------
$lockName = 'imunisasi_send_' . $recordId;
if (!imunisasiAcquireLock($lockName, 0)) {
    imunisasiJson(['status' => 'error', 'message' => 'This immunization is being sent by another request. Try again shortly.'], 409);
}

// ---------- Validasi dan Kirim ----------
try {
    $record = imunisasiGetRecord($recordId);
    if (!$record) {
        $result = ['ok' => false, 'code' => 404, 'message' => 'The immunization was not found.'];
    } elseif (trim((string) ($record['id_immunization'] ?? '')) !== '') {
        $result = ['ok' => false, 'code' => 409, 'message' => 'This immunization already has an Immunization ID.'];
    } else {
        $result = imunisasiSend($recordId, $sendOptions);
    }
} catch (Throwable $exception) {
    error_log('[Imunisasi send] ' . $exception->getMessage());
    $result = ['ok' => false, 'code' => 500, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
} finally {
    imunisasiReleaseLock($lockName);
}

if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Imunisasi');
    imunisasiJson(['status' => 'success', 'message' => 'Immunization sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
imunisasiJson([
    'status'    => 'error',
    'message'   => $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
], $result['code'] ?? (!empty($result['missing']) ? 422 : 502));
