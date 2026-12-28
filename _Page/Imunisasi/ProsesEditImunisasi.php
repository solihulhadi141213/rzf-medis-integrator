<?php
/**
 * ProsesEditImunisasi.php
 * Memproses perubahan imunisasi (pasien dan kunjungan tetap), mencatat waktu dan pengguna yang mengubah,
 * dan (opsional) mengirim/memperbarui resource Immunization SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiHasAccess('Edit Imunisasi')) {
    imunisasiJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
imunisasiRequireCsrf();

// ---------- Ambil Input ----------
$immunizationId = imunisasiPostId('id_imunisasi');
if ($immunizationId < 1) {
    imunisasiJson(['status' => 'error', 'message' => 'The immunization ID is invalid.'], 422);
}
$sendSatusehat = imunisasiInput('send_satusehat') === '1';

// ---------- Peran tenaga medis dan kategori imunisasi (hanya untuk pengiriman, tidak disimpan) ----------
try {
    $sendOptions = $sendSatusehat ? imunisasiSendOptions() : [];
} catch (InvalidArgumentException $exception) {
    imunisasiJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Kunci per pasien (pasien diambil dari data tersimpan) ----------
try {
    $patientStmt = $Conn->prepare('SELECT patientId FROM imunisasi WHERE id_imunisasi = :id LIMIT 1');
    $patientStmt->execute([':id' => $immunizationId]);
    $patientId = (int) $patientStmt->fetchColumn();
} catch (Throwable $exception) {
    error_log('[Imunisasi update lookup] ' . $exception->getMessage());
    imunisasiJson(['status' => 'error', 'message' => 'The immunization could not be updated.'], 500);
}
if ($patientId < 1) {
    imunisasiJson(['status' => 'error', 'message' => 'The immunization was not found.'], 404);
}
$lockName = 'imunisasi_patient_' . $patientId;
if (!imunisasiAcquireLock($lockName)) {
    imunisasiJson(['status' => 'error', 'message' => 'Another immunization for this patient is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar validasi dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT * FROM imunisasi WHERE id_imunisasi = :id FOR UPDATE');
    $lock->execute([':id' => $immunizationId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        imunisasiReleaseLock($lockName);
        imunisasiJson(['status' => 'error', 'message' => 'The immunization was not found.'], 404);
    }

    try {
        $data = imunisasiValidate($existing, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        imunisasiReleaseLock($lockName);
        imunisasiJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    $duplicate = imunisasiFindDuplicate($data, $immunizationId);
    if ($duplicate) {
        $Conn->rollBack();
        imunisasiReleaseLock($lockName);
        imunisasiJson(['status' => 'error', 'message' => imunisasiDuplicateMessage($duplicate, $data)], 409);
    }

    // Saat dikirim ke SATUSEHAT, ID Immunization lama dipertahankan agar resource diperbarui (PUT)
    if ($sendSatusehat) {
        $data['id_immunization'] = trim((string) ($existing['id_immunization'] ?? '')) !== '' ? $existing['id_immunization'] : null;
    }

    $assignments = [];
    foreach (imunisasiWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $Conn->prepare(
        'UPDATE imunisasi SET ' . implode(', ', $assignments) . ', UpdateAt = :UpdateAt, UpdateBy = :UpdateBy
         WHERE id_imunisasi = :recordId'
    )->execute(imunisasiWritableParameters($data) + [
        ':UpdateAt' => gmdate('Y-m-d H:i:s'),
        ':UpdateBy' => imunisasiAccountId(),
        ':recordId' => $immunizationId,
    ]);

    // Kelengkapan data SATUSEHAT diperiksa sebelum disimpan; bila kurang, perubahan dibatalkan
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
    error_log('[Imunisasi update] ' . $exception->getMessage());
    imunisasiJson(['status' => 'error', 'message' => 'The immunization could not be updated.'], 500);
}
imunisasiReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila pengiriman gagal.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Imunisasi');
    imunisasiJson(['status' => 'success', 'message' => 'Immunization updated successfully.']);
}
try {
    $result = imunisasiSend($immunizationId, $sendOptions);
} catch (Throwable $exception) {
    error_log('[Imunisasi update SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Imunisasi');
    imunisasiJson(['status' => 'success', 'message' => 'Immunization updated and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Imunisasi');
imunisasiJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Immunization updated, but sending to SATUSEHAT failed: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
