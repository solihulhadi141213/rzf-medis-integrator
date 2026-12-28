<?php
/**
 * ProsesTambahImunisasi.php
 * Memproses penambahan imunisasi (validasi wajib, format, waktu, duplikat), lalu (opsional)
 * mengirimnya ke resource Immunization SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiHasAccess('Tambah Imunisasi')) {
    imunisasiJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
imunisasiRequireCsrf();

$sendSatusehat = imunisasiInput('send_satusehat') === '1';

// ---------- Ambil dan Validasi Input ----------
try {
    $data = imunisasiValidate(null, $sendSatusehat);
    // Peran tenaga medis dan kategori imunisasi hanya dipakai untuk pengiriman (tidak disimpan)
    $sendOptions = $sendSatusehat ? imunisasiSendOptions() : [];
} catch (InvalidArgumentException $exception) {
    imunisasiJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('[Imunisasi create validate] ' . $exception->getMessage());
    imunisasiJson(['status' => 'error', 'message' => 'The immunization could not be validated.'], 500);
}

// ---------- Kunci per pasien selama cek duplikat dan penyimpanan ----------
$lockName = 'imunisasi_patient_' . $data['patientId'];
if (!imunisasiAcquireLock($lockName)) {
    imunisasiJson(['status' => 'error', 'message' => 'Another immunization for this patient is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
$immunizationId = 0;
try {
    $duplicate = imunisasiFindDuplicate($data);
    if ($duplicate) {
        imunisasiReleaseLock($lockName);
        imunisasiJson(['status' => 'error', 'message' => imunisasiDuplicateMessage($duplicate, $data)], 409);
    }

    $Conn->beginTransaction();
    $columns = imunisasiWritableColumns();
    $Conn->prepare(
        'INSERT INTO imunisasi (' . implode(', ', $columns) . ', CreateAt, CreateBy)
         VALUES (:' . implode(', :', $columns) . ', :CreateAt, :CreateBy)'
    )->execute(imunisasiWritableParameters($data) + [
        ':CreateAt' => gmdate('Y-m-d H:i:s'),
        ':CreateBy' => imunisasiAccountId(),
    ]);
    $immunizationId = (int) $Conn->lastInsertId();

    // Kelengkapan data SATUSEHAT diperiksa sebelum disimpan; bila kurang, seluruh proses dibatalkan
    if ($sendSatusehat) {
        $missing = imunisasiMissing(imunisasiGetRecord($immunizationId) ?? []);
        if ($missing) {
            $Conn->rollBack();
            imunisasiReleaseLock($lockName);
            imunisasiJson([
                'status'  => 'error',
                'message' => 'The data cannot be sent to SATUSEHAT yet. Complete the following, or uncheck the SATUSEHAT option:',
                'missing' => $missing,
            ], 422);
        }
    }
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    imunisasiReleaseLock($lockName);
    error_log('[Imunisasi create] ' . $exception->getMessage());
    imunisasiJson(['status' => 'error', 'message' => 'The immunization could not be saved.'], 500);
}
imunisasiReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila pengiriman gagal; pengguna dapat mengirim ulang melalui badge Kirim atau form edit.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Imunisasi');
    imunisasiJson(['status' => 'success', 'message' => 'Immunization saved successfully.']);
}
try {
    $result = imunisasiSend($immunizationId, $sendOptions);
} catch (Throwable $exception) {
    error_log('[Imunisasi create SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Imunisasi');
    imunisasiJson(['status' => 'success', 'message' => 'Immunization saved and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Imunisasi');
imunisasiJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Immunization saved, but sending to SATUSEHAT failed: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
