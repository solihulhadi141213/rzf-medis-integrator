<?php
/**
 * ProsesEdit.php
 * Memperbarui data master pasien.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Update Patient')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    patientJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
patientRequireCsrf();

// ---------- Ambil Input ----------
$id = filter_var($_POST['patientId'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    patientJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}
try {
    $data = patientReadFormData();
} catch (InvalidArgumentException $exception) {
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Validasi Input ----------
$validationMessage = patientValidateRecord($data);
if ($validationMessage !== null) {
    patientJson(['status' => 'error', 'message' => $validationMessage], 422);
}

$upload = $_FILES['photo'] ?? null;
if ($upload !== null && !is_array($upload)) {
    patientJson(['status' => 'error', 'message' => 'Invalid photo upload.'], 422);
}
$newPhotoName = null;
$oldPhotoName = null;

// ---------- Proses Database ----------
try {
    $data = patientApplyMother($data);
    if (!patientValidateRegions($data)) {
        patientJson(['status' => 'error', 'message' => 'The selected address regions are invalid.'], 422);
    }

    $Conn->beginTransaction();

    // Kunci record yang akan diubah
    $lockStmt = $Conn->prepare('SELECT noMedicalRecord, nik, photo FROM patient WHERE patientId = :id FOR UPDATE');
    $lockStmt->execute([':id' => (int)$id]);
    $existing = $lockStmt->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'Patient was not found.'], 404);
    }

    // Pasien yang menjadi ibu dari pasien bayi tidak boleh diubah menjadi bayi
    $childStmt = $Conn->prepare('SELECT COUNT(*) FROM patient WHERE motherMedicalRecord = :rm AND patientId <> :id');
    $childStmt->execute([':rm' => $existing['noMedicalRecord'], ':id' => (int)$id]);
    $childCount = (int)$childStmt->fetchColumn();
    if ($childCount > 0 && (int)$data['isInfant'] === 1) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'This patient is registered as the mother of infant patients and cannot be marked as an infant.'], 422);
    }

    $duplicateMessage = patientCheckDuplicates($data, (int)$id);
    if ($duplicateMessage !== null) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => $duplicateMessage], 409);
    }

    // Foto baru menggantikan foto lama
    $newPhotoName = patientStorePhoto($upload);
    $oldPhotoName = $newPhotoName !== null ? (string)($existing['photo'] ?? '') : null;
    $photoName = $newPhotoName ?? ($existing['photo'] ?? null);

    $assignments = [];
    foreach (patientWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $stmt = $Conn->prepare(
        'UPDATE patient SET ' . implode(', ', $assignments) . ',
            photo = :photo, updateBy = :updateBy, updateAt = :updateAt
         WHERE patientId = :id'
    );
    $stmt->execute(patientWritableParameters($data) + [
        ':photo'    => $photoName,
        ':updateBy' => (int)$SessionIdAkses,
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':id'       => (int)$id,
    ]);

    // Sinkronkan No.RM Ibu dan NIK pada pasien bayi yang mengacu ke pasien ini
    if ($childCount > 0
        && ($existing['noMedicalRecord'] !== $data['noMedicalRecord'] || (string)$existing['nik'] !== (string)$data['nik'])) {
        $syncStmt = $Conn->prepare(
            'UPDATE patient SET motherMedicalRecord = :newRm, nik = :nik
             WHERE motherMedicalRecord = :oldRm AND isInfant = 1'
        );
        $syncStmt->execute([
            ':newRm' => $data['noMedicalRecord'],
            ':nik'   => $data['nik'],
            ':oldRm' => $existing['noMedicalRecord'],
        ]);
    }

    $Conn->commit();

    if ($oldPhotoName !== null && $oldPhotoName !== '') {
        patientRemovePhoto($oldPhotoName);
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Patient');
    patientJson(['status' => 'success', 'message' => 'Patient was updated successfully.']);
} catch (InvalidArgumentException $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    patientRemovePhoto($newPhotoName);
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    patientRemovePhoto($newPhotoName);
    error_log('[Patient update] ' . $exception->getMessage());
    $isConflict = $exception instanceof PDOException && $exception->getCode() === '23000';
    $message = $isConflict ? 'One or more values already exist.' : 'Unable to update the patient record.';
    patientJson(['status' => 'error', 'message' => $message], $isConflict ? 409 : 500);
}
