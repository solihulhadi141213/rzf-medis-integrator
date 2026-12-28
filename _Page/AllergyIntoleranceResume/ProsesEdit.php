<?php
/**
 * ProsesEdit.php
 * Memproses perubahan data alergi pasien dan (opsional) mengirim/memperbarui resource AllergyIntolerance SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergyHasAccess('Update Allergy')) {
    allergyJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
allergyRequireCsrf();

// ---------- Ambil Input ----------
$allergyId = allergyPostId('allergyId');
if ($allergyId < 1) {
    allergyJson(['status' => 'error', 'message' => 'The allergy ID is invalid.'], 422);
}
$sendSatusehat = allergyInput('send_satusehat') === '1';

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar cek duplikat dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT satuSehatCode FROM allergy WHERE allergyId = :id FOR UPDATE');
    $lock->execute([':id' => $allergyId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        allergyJson(['status' => 'error', 'message' => 'The allergy data was not found.'], 404);
    }

    try {
        $data = allergyValidateRecord($allergyId, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        allergyJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    // Saat dikirim ulang ke SATUSEHAT, ID Allergy lama dipertahankan agar resource diperbarui (PUT)
    if ($sendSatusehat) {
        $data['satuSehatCode'] = trim((string) ($existing['satuSehatCode'] ?? '')) !== '' ? $existing['satuSehatCode'] : null;
    }

    $assignments = [];
    foreach (allergyWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $Conn->prepare(
        'UPDATE allergy SET ' . implode(', ', $assignments) . ', updateAt = :updateAt, updateBy = :updateBy
         WHERE allergyId = :allergyId'
    )->execute(allergyWritableParameters($data) + [
        ':updateAt'  => gmdate('Y-m-d H:i:s'),
        ':updateBy'  => allergyAccountId(),
        ':allergyId' => $allergyId,
    ]);

    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Allergy update] ' . $exception->getMessage());
    allergyJson(['status' => 'error', 'message' => 'The allergy data could not be updated.'], 500);
}

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila pengiriman gagal; pengguna dapat mengirim ulang melalui form edit.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Allergy');
    allergyJson(['status' => 'success', 'message' => 'Allergy data updated successfully.']);
}
try {
    $satusehatId = allergySendSatusehat($allergyId);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Allergy');
    allergyJson(['status' => 'success', 'message' => 'Allergy data updated and sent to SATUSEHAT (ID ' . $satusehatId . ').']);
} catch (UnexpectedValueException $exception) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Allergy');
    allergyJson([
        'status'  => 'success',
        'warning' => true,
        'message' => 'Allergy data updated, but sending to SATUSEHAT failed: ' . $exception->getMessage(),
    ]);
} catch (Throwable $exception) {
    error_log('[Allergy update SATUSEHAT] ' . $exception->getMessage());
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Allergy');
    allergyJson([
        'status'  => 'success',
        'warning' => true,
        'message' => 'Allergy data updated, but sending to SATUSEHAT failed.',
    ]);
}
