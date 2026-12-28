<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data alergi pasien, lalu (opsional) mengirimnya ke resource AllergyIntolerance SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergyHasAccess('Create Allergy')) {
    allergyJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
allergyRequireCsrf();

$sendSatusehat = allergyInput('send_satusehat') === '1';

// ---------- Ambil dan Validasi Input ----------
try {
    $data = allergyValidateRecord(0, $sendSatusehat);
} catch (InvalidArgumentException $exception) {
    allergyJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('[Allergy create validate] ' . $exception->getMessage());
    allergyJson(['status' => 'error', 'message' => 'The allergy data could not be validated.'], 500);
}

// ---------- Proses Database ----------
try {
    $columns = allergyWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $accountId = allergyAccountId();
    $Conn->prepare(
        'INSERT INTO allergy (' . implode(', ', $columns) . ', createAt, updateAt, createBy, updateBy)
         VALUES (:' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    )->execute(allergyWritableParameters($data) + [
        ':createAt' => $now,
        ':updateAt' => $now,
        ':createBy' => $accountId,
        ':updateBy' => $accountId,
    ]);
    $allergyId = (int) $Conn->lastInsertId();
} catch (Throwable $exception) {
    error_log('[Allergy create] ' . $exception->getMessage());
    allergyJson(['status' => 'error', 'message' => 'The allergy data could not be saved.'], 500);
}

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila pengiriman gagal; pengguna dapat mengirim ulang melalui form edit.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Allergy');
    allergyJson(['status' => 'success', 'message' => 'Allergy data saved successfully.']);
}
try {
    $satusehatId = allergySendSatusehat($allergyId);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Allergy');
    allergyJson(['status' => 'success', 'message' => 'Allergy data saved and sent to SATUSEHAT (ID ' . $satusehatId . ').']);
} catch (UnexpectedValueException $exception) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Allergy');
    allergyJson([
        'status'  => 'success',
        'warning' => true,
        'message' => 'Allergy data saved, but sending to SATUSEHAT failed: ' . $exception->getMessage(),
    ]);
} catch (Throwable $exception) {
    error_log('[Allergy create SATUSEHAT] ' . $exception->getMessage());
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Allergy');
    allergyJson([
        'status'  => 'success',
        'warning' => true,
        'message' => 'Allergy data saved, but sending to SATUSEHAT failed.',
    ]);
}
