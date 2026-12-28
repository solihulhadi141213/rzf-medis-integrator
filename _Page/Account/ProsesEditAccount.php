<?php
/**
 * ProsesEditAccount.php
 * Memperbarui informasi akun dan foto profil sesuai izin.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses, token, dan identitas akun ----------
accountRequireAccess('Update Account');
accountRequireCsrf();
$id = filter_var(accountPost('accountId', 12), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    accountJson(['status' => 'error', 'message' => 'A valid account ID is required.'], 422);
}
$record = accountGetRecord((int) $id);
if (!$record) {
    accountJson(['status' => 'error', 'message' => 'The account was not found.'], 404);
}

// ---------- Ambil dan validasi data akun ----------
$name = accountPost('name', 255);
$email = accountPost('email', 255);
$phone = accountPost('phone', 15);
$status = accountPost('status', 1);
$levelSubmitted = array_key_exists('id_account_level', $_POST);
$levelValue = accountPost('id_account_level', 12);
$currentLevel = $record['id_account_level'] === null ? null : (int) $record['id_account_level'];
$levelId = !$levelSubmitted
    ? $currentLevel
    : ($levelValue === '' ? null : filter_var($levelValue, FILTER_VALIDATE_INT));
$errors = [];

if ($name === '' || $name !== strip_tags($name) || preg_match('/[\x00-\x1F\x7F]/u', $name) === 1) {
    $errors['name'] = 'Enter a valid account name.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Enter a valid email address.';
}
if ($phone !== '' && preg_match('/^[0-9]{1,15}$/', $phone) !== 1) {
    $errors['phone'] = 'The contact number must contain up to 15 digits.';
}
if (!in_array($status, ['0', '1'], true)) {
    $errors['status'] = 'Select a valid account status.';
}

$canUpdateLevel = accountHasAccess('Update Account Level');
if (!$canUpdateLevel) {
    $levelId = $currentLevel;
} elseif ($levelId === false || ($levelId !== null && $levelId < 1)) {
    $errors['id_account_level'] = 'Select a valid account level.';
}

$upload = $_FILES['photo'] ?? null;
$hasUpload = is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
$deletePhoto = accountPost('delete_photo', 1) === '1';
if ($hasUpload && !accountHasAccess('Update Foto Account')) {
    accountJson(['status' => 'error', 'message' => 'You do not have permission to update profile photos.'], 403);
}
if ($deletePhoto && !accountHasAccess('Delete Foto Account')) {
    accountJson(['status' => 'error', 'message' => 'You do not have permission to delete profile photos.'], 403);
}
if ($hasUpload && $deletePhoto) {
    $errors['photo'] = 'Choose either a replacement photo or photo removal.';
}
if ($errors) {
    accountJson(['status' => 'error', 'message' => 'Please correct the highlighted fields.', 'errors' => $errors], 422);
}

// ---------- Validasi relasi, simpan foto, dan perbarui data ----------
$newPhoto = null;
try {
    if ($levelId !== null) {
        $levelStmt = $Conn->prepare('SELECT 1 FROM account_level WHERE id_account_level = :id LIMIT 1');
        $levelStmt->execute([':id' => (int) $levelId]);
        if (!$levelStmt->fetchColumn()) {
            accountJson(['status' => 'error', 'message' => 'The selected account level was not found.'], 422);
        }
    }
    if ($hasUpload) {
        try {
            $newPhoto = accountStorePhoto($upload);
        } catch (InvalidArgumentException $exception) {
            accountJson(['status' => 'error', 'message' => $exception->getMessage(), 'errors' => ['photo' => $exception->getMessage()]], 422);
        }
    }

    $Conn->beginTransaction();
    $accountLockList = $Conn->prepare('SELECT accountId FROM account ORDER BY accountId FOR UPDATE');
    $accountLockList->execute();
    $accountLockList->fetchAll(PDO::FETCH_COLUMN);
    $duplicate = $Conn->prepare('SELECT accountId FROM account WHERE email = :email AND accountId <> :id LIMIT 1');
    $duplicate->execute([':email' => $email, ':id' => (int) $id]);
    if ($duplicate->fetchColumn() !== false) {
        $Conn->rollBack();
        if ($newPhoto && is_file($newPhoto['path'])) {
            @unlink($newPhoto['path']);
        }
        accountJson(['status' => 'error', 'message' => 'An account with this email already exists.', 'errors' => ['email' => 'This email is already in use.']], 409);
    }

    $photoValue = $newPhoto['name'] ?? ($deletePhoto ? null : $record['photo']);
    $now = gmdate('Y-m-d H:i:s');
    $update = $Conn->prepare(
        'UPDATE account SET id_account_level = :level_id, photo = :photo, name = :name, email = :email, '
        . 'phone = :phone, status = :status, updatedBy = :updated_by, updatedDate = :updated_date '
        . 'WHERE accountId = :id'
    );
    $update->execute([
        ':level_id' => $levelId,
        ':photo' => $photoValue,
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone === '' ? null : $phone,
        ':status' => $status,
        ':updated_by' => (int) $SessionIdAkses,
        ':updated_date' => $now,
        ':id' => (int) $id,
    ]);
    $Conn->commit();

    if (($newPhoto || $deletePhoto) && !empty($record['photo'])) {
        accountDeletePhotoFile((string) $record['photo']);
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Account');
    accountJson(['status' => 'success', 'message' => 'The account was updated successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    if ($newPhoto && is_file($newPhoto['path'])) {
        @unlink($newPhoto['path']);
    }
    error_log('[Account update] ' . $exception->getMessage());
    accountJson(['status' => 'error', 'message' => 'The account could not be updated.'], 500);
}
