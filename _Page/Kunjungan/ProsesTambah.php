<?php
/**
 * ProsesTambah.php
 * Menambahkan data kunjungan baru, mencatat status awal, menyimpan DPJP,
 * lalu (bila dicentang) mengirim resource Encounter ke SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Create Encounter')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    patientJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
encounterRequireCsrf();

$accountId = (int)$SessionIdAkses;

// ---------- Ambil dan Validasi Input ----------
try {
    $data = encounterValidateRecord(encounterReadFormData());
} catch (InvalidArgumentException $exception) {
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();
    encounterValidateRelations($data);
    if ($data['sendSatusehat']) {
        encounterCheckSatusehatPrerequisites($data);
    }

    $columns = encounterWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $stmt = $Conn->prepare(
        'INSERT INTO encounter (' . implode(', ', $columns) . ', createAt, updateAt, createBy, updateBy)
         VALUES (:' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    );
    $stmt->execute(encounterWritableParameters($data) + [
        ':createAt' => $now,
        ':updateAt' => $now,
        ':createBy' => $accountId,
        ':updateBy' => $accountId,
    ]);
    $encounterId = (int)$Conn->lastInsertId();

    encounterLogStatus($encounterId, $data['status'], $accountId);
    encounterSaveAttender($encounterId, $data['medicalPersonelId'], $accountId);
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
    error_log('[Encounter create] ' . $exception->getMessage());
    $isConflict = $exception instanceof PDOException && $exception->getCode() === '23000';
    $message = $isConflict ? 'One or more values already exist.' : 'Unable to save the visit record.';
    patientJson(['status' => 'error', 'message' => $message], $isConflict ? 409 : 500);
}

// ---------- Kirim ke SATUSEHAT (setelah data tersimpan) ----------
if ($data['sendSatusehat']) {
    try {
        $encounterIhs = encounterSendSatusehat($encounterId);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Encounter');
        patientJson([
            'status'      => 'success',
            'message'     => 'Visit was added and sent to SATUSEHAT (Encounter ID ' . $encounterIhs . ').',
            'encounterId' => $encounterId,
        ]);
    } catch (UnexpectedValueException $exception) {
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Encounter');
        patientJson([
            'status'      => 'success',
            'warning'     => true,
            'message'     => 'Visit was added, but sending to SATUSEHAT failed: ' . $exception->getMessage(),
            'encounterId' => $encounterId,
        ]);
    } catch (Throwable $exception) {
        error_log('[Encounter create SATUSEHAT] ' . $exception->getMessage());
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Encounter');
        patientJson([
            'status'      => 'success',
            'warning'     => true,
            'message'     => 'Visit was added, but sending to SATUSEHAT failed.',
            'encounterId' => $encounterId,
        ]);
    }
}

LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Encounter');
patientJson(['status' => 'success', 'message' => 'Visit was added successfully.', 'encounterId' => $encounterId]);
