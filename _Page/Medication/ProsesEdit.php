<?php
/**
 * ProsesEdit.php
 * Memproses perubahan data obat/alkes dan (opsional) memperbarui resource Medication SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('Update Medication')) {
    medicationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationRequireCsrf();

// ---------- Ambil Input ----------
$medicationId = medicationPostId('medicationId');
if ($medicationId < 1) {
    medicationJson(['status' => 'error', 'message' => 'The medication ID is invalid.'], 422);
}
$sendSatusehat = medicationInput('send_satusehat') === '1';

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar cek duplikat dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT satuSehatCode FROM medication WHERE medicationId = :id FOR UPDATE');
    $lock->execute([':id' => $medicationId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        medicationJson(['status' => 'error', 'message' => 'The medication was not found.'], 404);
    }

    try {
        $data = medicationValidateRecord(medicationReadFormData(), $medicationId, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        medicationJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    // Saat dikirim ulang ke SATUSEHAT, ID Medication lama dipertahankan agar resource diperbarui (PUT)
    if ($sendSatusehat) {
        $data['satuSehatCode'] = ($existing['satuSehatCode'] ?? '') !== '' ? $existing['satuSehatCode'] : null;
    }

    $assignments = [];
    foreach (medicationWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $stmt = $Conn->prepare(
        'UPDATE medication SET ' . implode(', ', $assignments) . ', updateAt = :updateAt, updateBy = :updateBy
         WHERE medicationId = :medicationId'
    );
    $stmt->execute(medicationWritableParameters($data) + [
        ':updateAt'     => gmdate('Y-m-d H:i:s'),
        ':updateBy'     => !empty($SessionIdAkses) ? (int) $SessionIdAkses : null,
        ':medicationId' => $medicationId,
    ]);

    $Conn->commit();
} catch (PDOException $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Medication update] ' . $exception->getMessage());
    $message = $exception->getCode() === '23000'
        ? 'The code or Medication ID is already registered.'
        : 'The medication could not be updated.';
    medicationJson(['status' => 'error', 'message' => $message], 500);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Medication update] ' . $exception->getMessage());
    medicationJson(['status' => 'error', 'message' => 'The medication could not be updated.'], 500);
}

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila pengiriman gagal; pengguna dapat mengirim ulang melalui form edit.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication');
    medicationJson(['status' => 'success', 'message' => 'Medication updated successfully.']);
}
try {
    $satusehatId = medicationSendSatusehat($medicationId);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication');
    medicationJson(['status' => 'success', 'message' => 'Medication updated and sent to SATUSEHAT (ID ' . $satusehatId . ').']);
} catch (UnexpectedValueException $exception) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication');
    medicationJson([
        'status'  => 'success',
        'warning' => true,
        'message' => 'Medication updated, but sending to SATUSEHAT failed: ' . $exception->getMessage(),
    ]);
} catch (Throwable $exception) {
    error_log('[Medication update SATUSEHAT] ' . $exception->getMessage());
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication');
    medicationJson([
        'status'  => 'success',
        'warning' => true,
        'message' => 'Medication updated, but sending to SATUSEHAT failed.',
    ]);
}
