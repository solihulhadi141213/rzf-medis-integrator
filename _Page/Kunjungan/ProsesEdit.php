<?php
/**
 * ProsesEdit.php
 * Memperbarui data kunjungan, mencatat perubahan status, memperbarui DPJP,
 * lalu (bila dicentang) mengirim/memperbarui resource Encounter di SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Update Encounter')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    patientJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
encounterRequireCsrf();

$accountId = (int)$SessionIdAkses;
$encounterId = filter_var($_POST['encounterId'] ?? '', FILTER_VALIDATE_INT);
if (!$encounterId || $encounterId < 1) {
    patientJson(['status' => 'error', 'message' => 'Invalid visit ID.'], 422);
}

// ---------- Ambil dan Validasi Input ----------
try {
    $data = encounterValidateRecord(encounterReadFormData());
} catch (InvalidArgumentException $exception) {
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();
    $lockStmt = $Conn->prepare('SELECT * FROM encounter WHERE encounterId = :id FOR UPDATE');
    $lockStmt->execute([':id' => $encounterId]);
    $current = $lockStmt->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'Visit was not found.'], 404);
    }

    // Saat dikirim ulang, ID Encounter yang sudah tersimpan dipertahankan untuk pembaruan (PUT)
    if ($data['sendSatusehat']) {
        $data['satuSehatCode'] = ($current['satuSehatCode'] ?? '') !== '' ? $current['satuSehatCode'] : null;
    }

    encounterValidateRelations($data, (int)$encounterId, $current);
    if ($data['sendSatusehat']) {
        encounterCheckSatusehatPrerequisites($data);
    }

    $assignments = [];
    foreach (encounterWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $stmt = $Conn->prepare(
        'UPDATE encounter SET ' . implode(', ', $assignments) . ', updateAt = :updateAt, updateBy = :updateBy
         WHERE encounterId = :encounterId'
    );
    $stmt->execute(encounterWritableParameters($data) + [
        ':updateAt'    => gmdate('Y-m-d H:i:s'),
        ':updateBy'    => $accountId,
        ':encounterId' => $encounterId,
    ]);

    if ($current['status'] !== $data['status']) {
        encounterLogStatus((int)$encounterId, $data['status'], $accountId);
    }
    encounterSaveAttender((int)$encounterId, $data['medicalPersonelId'], $accountId);
    $Conn->commit();
} catch (InvalidArgumentException $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (DomainException $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 409);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Encounter update] ' . $exception->getMessage());
    $isConflict = $exception instanceof PDOException && $exception->getCode() === '23000';
    $message = $isConflict ? 'One or more values already exist.' : 'Unable to update the visit record.';
    patientJson(['status' => 'error', 'message' => $message], $isConflict ? 409 : 500);
}

// ---------- Kirim ke SATUSEHAT (setelah data tersimpan) ----------
if ($data['sendSatusehat']) {
    try {
        $encounterIhs = encounterSendSatusehat((int)$encounterId);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Encounter');
        patientJson([
            'status'  => 'success',
            'message' => 'Visit was updated and sent to SATUSEHAT (Encounter ID ' . $encounterIhs . ').',
        ]);
    } catch (UnexpectedValueException $exception) {
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Encounter');
        patientJson([
            'status'  => 'success',
            'warning' => true,
            'message' => 'Visit was updated, but sending to SATUSEHAT failed: ' . $exception->getMessage(),
        ]);
    } catch (Throwable $exception) {
        error_log('[Encounter update SATUSEHAT] ' . $exception->getMessage());
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Encounter');
        patientJson([
            'status'  => 'success',
            'warning' => true,
            'message' => 'Visit was updated, but sending to SATUSEHAT failed.',
        ]);
    }
}

LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Encounter');
patientJson(['status' => 'success', 'message' => 'Visit was updated successfully.']);
