<?php
/**
 * ProsesEdit.php
 * Memperbarui data tenaga medis.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('Update Medical Personel')) {
    medicalPersonelJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicalPersonelRequireCsrf();

$id = filter_var($_POST['medicalPersonelId'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    medicalPersonelJson(['status' => 'error', 'message' => 'The medical personel ID is invalid.'], 422);
}

try {
    $data = medicalPersonelReadFormData();
} catch (InvalidArgumentException $exception) {
    medicalPersonelJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}
$validationMessage = medicalPersonelValidateRecord($data);
if ($validationMessage !== null) {
    medicalPersonelJson(['status' => 'error', 'message' => $validationMessage], 422);
}
try {
    $validRegions = medicalPersonelValidateRegions($data);
} catch (Throwable $exception) {
    error_log('[MedicalPersonel update regions] ' . $exception->getMessage());
    medicalPersonelJson(['status' => 'error', 'message' => 'Unable to validate the selected address regions.'], 500);
}
if (!$validRegions) {
    medicalPersonelJson(['status' => 'error', 'message' => 'The selected address regions are invalid.'], 422);
}

$upload = $_FILES['photo'] ?? null;
if ($upload !== null && !is_array($upload)) {
    medicalPersonelJson(['status' => 'error', 'message' => 'Invalid photo upload.'], 422);
}
if (is_array($upload)
    && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
    && !medicalPersonelHasAccess('Update Medical Personel Photo')) {
    medicalPersonelJson(['status' => 'error', 'message' => 'You are not allowed to update the medical personel photo.'], 403);
}
$newPhotoName = null;
$oldPhotoName = null;

try {
    $Conn->beginTransaction();
    $lockStmt = $Conn->prepare(
        'SELECT photo, status FROM medical_personel WHERE medicalPersonelId = :id FOR UPDATE'
    );
    $lockStmt->execute([':id' => (int)$id]);
    $existing = $lockStmt->fetch(PDO::FETCH_ASSOC);
    if (!$existing || (int)$existing['status'] !== 1) {
        $Conn->rollBack();
        medicalPersonelJson(['status' => 'error', 'message' => 'Medical personel was not found.'], 404);
    }

    $duplicateMessage = medicalPersonelCheckDuplicates($data, (int)$id);
    if ($duplicateMessage !== null) {
        $Conn->rollBack();
        medicalPersonelJson(['status' => 'error', 'message' => $duplicateMessage], 409);
    }

    $newPhotoName = medicalPersonelStorePhoto($upload);
    $oldPhotoName = $newPhotoName !== null ? (string)($existing['photo'] ?? '') : null;
    $photoName = $newPhotoName ?? ($existing['photo'] ?? null);
    $stmt = $Conn->prepare(
        'UPDATE medical_personel SET
            medicalPersonelCode = :code,
            id_practitioner = :practitioner,
            medicalPersonelCategory = :category,
            nik = :nik,
            name = :name,
            gender = :gender,
            email = :email,
            phone = :phone,
            citizenshipStatus = :citizenship,
            provinceId = :province,
            cityId = :city,
            districtId = :district,
            villageId = :village,
            postalCode = :postalCode,
            address = :address,
            photo = :photo,
            updatedBy = :updatedBy,
            updatedDate = :updatedDate
         WHERE medicalPersonelId = :id AND status = 1'
    );
    $stmt->execute([
        ':code' => $data['medicalPersonelCode'],
        ':practitioner' => $data['id_practitioner'],
        ':category' => $data['medicalPersonelCategory'],
        ':nik' => $data['nik'],
        ':name' => $data['name'],
        ':gender' => $data['gender'],
        ':email' => $data['email'],
        ':phone' => $data['phone'],
        ':citizenship' => $data['citizenshipStatus'],
        ':province' => $data['provinceId'],
        ':city' => $data['cityId'],
        ':district' => $data['districtId'],
        ':village' => $data['villageId'],
        ':postalCode' => $data['postalCode'],
        ':address' => $data['address'],
        ':photo' => $photoName,
        ':updatedBy' => (int)$SessionIdAkses,
        ':updatedDate' => gmdate('Y-m-d H:i:s'),
        ':id' => (int)$id,
    ]);
    $Conn->commit();

    if ($oldPhotoName !== null && $oldPhotoName !== '') {
        medicalPersonelRemovePhoto($oldPhotoName);
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medical Personel');
    medicalPersonelJson(['status' => 'success', 'message' => 'Medical personel was updated successfully.']);
} catch (InvalidArgumentException $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    medicalPersonelRemovePhoto($newPhotoName);
    medicalPersonelJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    medicalPersonelRemovePhoto($newPhotoName);
    error_log('[MedicalPersonel update] ' . $exception->getMessage());
    $isConflict = $exception instanceof PDOException && $exception->getCode() === '23000';
    $message = $isConflict
        ? 'One or more values already exist.'
        : 'Unable to update the medical personel record.';
    medicalPersonelJson(['status' => 'error', 'message' => $message], $isConflict ? 409 : 500);
}
