<?php
/**
 * ProsesTambahAccount.php
 * Memvalidasi dan membuat akun pengguna baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses, token, dan input ----------
accountRequireAccess('Create Account');
accountRequireCsrf();
$name = accountPost('name', 255);
$email = accountPost('email', 255);
$phone = accountPost('phone', 15);
$password = $_POST['password'] ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';
$password = is_string($password) ? $password : '';
$passwordConfirm = is_string($passwordConfirm) ? $passwordConfirm : '';
$statusValue = accountPost('status', 1);
$levelValue = accountPost('id_account_level', 12);
$levelId = $levelValue === '' ? null : filter_var($levelValue, FILTER_VALIDATE_INT);

// ---------- Validasi data akun ----------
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
if ($password === '' || strlen($password) < 5 || strlen($password) > 20 || preg_match('/^[A-Za-z0-9]+$/', $password) !== 1) {
    $errors['password'] = 'The password must contain 5 to 20 letters or digits.';
}
if ($password !== $passwordConfirm) {
    $errors['password_confirm'] = 'The password confirmation does not match.';
}
if (!in_array($statusValue, ['0', '1'], true)) {
    $errors['status'] = 'Select a valid account status.';
}
if ($levelId === false || ($levelId !== null && $levelId < 1)) {
    $errors['id_account_level'] = 'Select a valid account level.';
} elseif ($levelId !== null && !accountHasAccess('Update Account Level')) {
    $errors['id_account_level'] = 'You do not have permission to assign an account level.';
}
if ($errors) {
    accountJson(['status' => 'error', 'message' => 'Please correct the highlighted fields.', 'errors' => $errors], 422);
}

// ---------- Simpan akun baru ----------
try {
    if ($levelId !== null) {
        $levelStmt = $Conn->prepare('SELECT 1 FROM account_level WHERE id_account_level = :id LIMIT 1');
        $levelStmt->execute([':id' => (int) $levelId]);
        if (!$levelStmt->fetchColumn()) {
            accountJson(['status' => 'error', 'message' => 'The selected account level was not found.'], 422);
        }
    }

    $Conn->beginTransaction();
    $accountLockList = $Conn->prepare('SELECT accountId FROM account ORDER BY accountId FOR UPDATE');
    $accountLockList->execute();
    $accountLockList->fetchAll(PDO::FETCH_COLUMN);
    $duplicate = $Conn->prepare('SELECT accountId FROM account WHERE email = :email LIMIT 1');
    $duplicate->execute([':email' => $email]);
    if ($duplicate->fetchColumn() !== false) {
        $Conn->rollBack();
        accountJson(['status' => 'error', 'message' => 'An account with this email already exists.', 'errors' => ['email' => 'This email is already in use.']], 409);
    }

    $now = gmdate('Y-m-d H:i:s');
    $stmt = $Conn->prepare(
        'INSERT INTO account (id_account_level, photo, name, email, phone, password, status, createdBy, createdDate, updatedBy, updatedDate) '
        . 'VALUES (:level_id, NULL, :name, :email, :phone, :password, :status, :created_by, :created_date, :updated_by, :updated_date)'
    );
    $stmt->execute([
        ':level_id' => $levelId === null ? null : (int) $levelId,
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone === '' ? null : $phone,
        ':password' => password_hash($password, PASSWORD_DEFAULT),
        ':status' => $statusValue,
        ':created_by' => (int) $SessionIdAkses,
        ':created_date' => $now,
        ':updated_by' => (int) $SessionIdAkses,
        ':updated_date' => $now,
    ]);
    $id = (int) $Conn->lastInsertId();

    // Salin izin fitur dari level yang dipilih ke izin langsung akun.
    if ($levelId !== null) {
        $copyPermissions = $Conn->prepare(
            'INSERT INTO account_permission (accountId, id_service_feature) '
            . 'SELECT :account_id, selected_features.id_service_feature '
            . 'FROM (SELECT DISTINCT id_service_feature FROM account_level_reference '
            . 'WHERE id_account_level = :level_id) AS selected_features'
        );
        $copyPermissions->execute([
            ':account_id' => $id,
            ':level_id' => (int) $levelId,
        ]);
    }

    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Account');
    accountJson(['status' => 'success', 'message' => 'The account was created successfully.', 'data' => ['accountId' => $id]], 201);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Account create] ' . $exception->getMessage());
    accountJson(['status' => 'error', 'message' => 'The account could not be created.'], 500);
}
