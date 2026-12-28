<?php
/**
 * ProsesTambah.php
 * Menambahkan tenaga medis baru.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('Create Medical Personel')) {
    medicalPersonelJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicalPersonelRequireCsrf();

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
    error_log('[MedicalPersonel create regions] ' . $exception->getMessage());
    medicalPersonelJson(['status' => 'error', 'message' => 'Unable to validate the selected address regions.'], 500);
}
if (!$validRegions) {
    medicalPersonelJson(['status' => 'error', 'message' => 'The selected address regions are invalid.'], 422);
}

$upload = $_FILES['photo'] ?? null;
if ($upload !== null && !is_array($upload)) {
    medicalPersonelJson(['status' => 'error', 'message' => 'Invalid photo upload.'], 422);
}
$photoName = null;

try {
    $photoName = medicalPersonelStorePhoto($upload);
    $Conn->beginTransaction();

    $duplicateMessage = medicalPersonelCheckDuplicates($data);
    if ($duplicateMessage !== null) {
        $Conn->rollBack();
        medicalPersonelRemovePhoto($photoName);
        medicalPersonelJson(['status' => 'error', 'message' => $duplicateMessage], 409);
    }

    $now = gmdate('Y-m-d H:i:s');
    $stmt = $Conn->prepare(
        'INSERT INTO medical_personel
            (medicalPersonelCode, id_practitioner, medicalPersonelCategory, nik, name, gender, email, phone,
             citizenshipStatus, provinceId, cityId, districtId, villageId, postalCode, address, photo, status,
             createdBy, createdDate, updatedBy, updatedDate)
         VALUES
            (:code, :practitioner, :category, :nik, :name, :gender, :email, :phone,
             :citizenship, :province, :city, :district, :village, :postalCode, :address, :photo, 1,
             :createdBy, :createdDate, :updatedBy, :updatedDate)'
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
        ':createdBy' => (int)$SessionIdAkses,
        ':createdDate' => $now,
        ':updatedBy' => (int)$SessionIdAkses,
        ':updatedDate' => $now,
    ]);

    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Medical Personel');
    medicalPersonelJson(['status' => 'success', 'message' => 'Medical personel was added successfully.']);
} catch (InvalidArgumentException $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    medicalPersonelRemovePhoto($photoName);
    medicalPersonelJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    medicalPersonelRemovePhoto($photoName);
    error_log('[MedicalPersonel create] ' . $exception->getMessage());
    $isConflict = $exception instanceof PDOException && $exception->getCode() === '23000';
    $message = $isConflict
        ? 'One or more values already exist.'
        : 'Unable to save the medical personel record.';
    medicalPersonelJson(['status' => 'error', 'message' => $message], $isConflict ? 409 : 500);
}
