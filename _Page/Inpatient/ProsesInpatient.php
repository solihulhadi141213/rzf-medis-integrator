<?php
/**
 * ProsesInpatient.php
 * Memproses tambah, edit, dan hapus data master rawat inap.
 */

require_once __DIR__ . '/Common.php';

function inpatientCreateLocation(PDO $connection, string $code, string $name, ?string $parentLocationId, int $status): string
{
    $credentialStmt = $connection->prepare('SELECT organizationId, baseUrl FROM satusehat WHERE status = 1 LIMIT 1');
    $credentialStmt->execute();
    $credential = $credentialStmt->fetch(PDO::FETCH_ASSOC);
    if (!$credential) {
        throw new RuntimeException('Tidak ada kredensial SATUSEHAT yang aktif.');
    }

    $tokenResult = generateTokenSatusehat($connection);
    if (($tokenResult['status'] ?? '') !== 'success' || empty($tokenResult['token'])) {
        throw new RuntimeException('Gagal mendapatkan token SATUSEHAT.');
    }

    $locationData = [
        'resourceType' => 'Location',
        'identifier' => [[
            'system' => 'http://sys-ids.kemkes.go.id/location/' . $credential['organizationId'],
            'value' => $code
        ]],
        'name' => $name,
        'status' => $status === 1 ? 'active' : 'inactive'
    ];
    if ($parentLocationId !== null) {
        $locationData['partOf'] = ['reference' => 'Location/' . $parentLocationId];
    }

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => rtrim((string) $credential['baseUrl'], '/') . '/fhir-r4/v1/Location',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($locationData, JSON_UNESCAPED_SLASHES),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $tokenResult['token']
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        error_log('[Inpatient] SATUSEHAT Location request failed: ' . $curlError);
        throw new RuntimeException('Gagal menghubungi SATUSEHAT untuk membuat ID Location.');
    }
    if (!in_array($httpCode, [200, 201], true)) {
        error_log('[Inpatient] SATUSEHAT Location returned HTTP ' . $httpCode);
        throw new RuntimeException('SATUSEHAT menolak pembuatan ID Location.');
    }

    $result = json_decode($response, true);
    $locationId = is_array($result) ? trim((string) ($result['id'] ?? '')) : '';
    if ($locationId === '' || mb_strlen($locationId, 'UTF-8') > 50) {
        throw new RuntimeException('SATUSEHAT tidak mengembalikan ID Location yang valid.');
    }
    return $locationId;
}

inpatientRequireCsrf();

$level = inpatientPost('level', 20);
$id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
$id = $id !== false ? (int) $id : 0;
if (isset($_POST['id']) && $id < 1) {
    inpatientJson(['status' => 'error', 'message' => 'ID data rawat inap tidak valid.'], 422);
}
$action = isset($_POST['id']) ? 'edit_or_delete' : 'create';
$status = filter_var($_POST['status'] ?? 1, FILTER_VALIDATE_INT);
$status = $status !== false && in_array((int) $status, [0, 1], true) ? (int) $status : -1;
$generateLocation = ($_POST['generateLocation'] ?? '') === '1';
$satuSehatCode = inpatientPost('satuSehatCode', 50);
if ($generateLocation) {
    $satuSehatCode = '';
}

if (!in_array($level, ['class', 'room', 'bed'], true)) {
    inpatientJson(['status' => 'error', 'message' => 'Invalid inpatient level.'], 422);
}

try {
    $isDeleteRequest = $id > 0
        && !isset($_POST['inpatientClassCode'])
        && !isset($_POST['inpatientRoomCode'])
        && !isset($_POST['inpatientBedCode']);
    if ($isDeleteRequest) {
        $Conn->beginTransaction();
        $deleteFeature = $level === 'class' ? 'Delete Class' : ($level === 'room' ? 'Delete Room' : 'Delete Bed');
        inpatientRequireAccess($deleteFeature);
        if ($level === 'class') {
            $check = $Conn->prepare('SELECT 1 FROM inpatient_room WHERE inpatientClassId = :id LIMIT 1');
            $check->execute([':id' => $id]);
            if ($check->fetch()) {
                inpatientJson(['status' => 'error', 'message' => 'Kelas tidak dapat dihapus karena masih memiliki ruangan.'], 409);
            }
            $stmt = $Conn->prepare('DELETE FROM inpatient_class WHERE inpatientClassId = :id');
        } elseif ($level === 'room') {
            $check = $Conn->prepare('SELECT 1 FROM inpatient_bed WHERE inpatientRoomId = :id LIMIT 1');
            $check->execute([':id' => $id]);
            if ($check->fetch()) {
                inpatientJson(['status' => 'error', 'message' => 'Ruangan tidak dapat dihapus karena masih memiliki tempat tidur.'], 409);
            }
            $stmt = $Conn->prepare('DELETE FROM inpatient_room WHERE inpatientRoomId = :id');
        } else {
            $stmt = $Conn->prepare('DELETE FROM inpatient_bed WHERE inpatientBedId = :id');
        }
        $stmt->execute([':id' => $id]);
        $Conn->commit();
        LogFeatureActivity($Conn, (int) $SessionIdAkses, $deleteFeature);
        inpatientJson(['status' => 'success', 'message' => 'Data berhasil dihapus.']);
    }

    if ($level === 'class') {
        inpatientRequireAccess($action === 'create' ? 'Create Class' : 'Update Class');
        $code = inpatientPost('inpatientClassCode', 20);
        $name = inpatientPost('inpatientClassName', 100);
        if ($code === '' || $name === '' || $status === -1) {
            inpatientJson(['status' => 'error', 'message' => 'Kode, nama, dan status kelas wajib diisi dengan benar.'], 422);
        }
        if (isset($_POST['id']) && $id > 0) {
            inpatientRequireAccess('Update Class');
        }
    } elseif ($level === 'room') {
        inpatientRequireAccess($action === 'create' ? 'Create Room' : 'Update Room');
        $classId = filter_var($_POST['inpatientClassId'] ?? 0, FILTER_VALIDATE_INT);
        $classId = $classId !== false ? (int) $classId : 0;
        $code = inpatientPost('inpatientRoomCode', 20);
        $name = inpatientPost('inpatientRoomName', 100);
        if ($classId < 1 || $code === '' || $name === '' || $status === -1) {
            inpatientJson(['status' => 'error', 'message' => 'Kelas, kode, nama, dan status ruangan wajib diisi dengan benar.'], 422);
        }
        $check = $Conn->prepare('SELECT inpatientClassId, satuSehatCode FROM inpatient_class WHERE inpatientClassId = :id LIMIT 1');
        $check->execute([':id' => $classId]);
        $class = $check->fetch(PDO::FETCH_ASSOC);
        if (!$class) {
            inpatientJson(['status' => 'error', 'message' => 'Kelas rawat inap tidak ditemukan.'], 422);
        }
        $parentLocationId = !empty($class['satuSehatCode']) ? (string) $class['satuSehatCode'] : null;
    } else {
        inpatientRequireAccess($action === 'create' ? 'Create Bed' : 'Update Bed');
        $roomId = filter_var($_POST['inpatientRoomId'] ?? 0, FILTER_VALIDATE_INT);
        $roomId = $roomId !== false ? (int) $roomId : 0;
        $code = inpatientPost('inpatientBedCode', 50);
        $gender = inpatientPost('genderPolicy', 10);
        if ($roomId < 1 || $code === '' || !in_array($gender, ['Male', 'Female', 'Unisex'], true) || $status === -1) {
            inpatientJson(['status' => 'error', 'message' => 'Ruangan, kode, gender policy, dan status tempat tidur wajib diisi dengan benar.'], 422);
        }
        $check = $Conn->prepare('SELECT inpatientClassId, satuSehatCode, inpatientRoomName FROM inpatient_room WHERE inpatientRoomId = :id LIMIT 1');
        $check->execute([':id' => $roomId]);
        $room = $check->fetch(PDO::FETCH_ASSOC);
        if (!$room) {
            inpatientJson(['status' => 'error', 'message' => 'Ruangan rawat inap tidak ditemukan.'], 422);
        }
        $classId = (int) $room['inpatientClassId'];
        $parentLocationId = !empty($room['satuSehatCode']) ? (string) $room['satuSehatCode'] : null;
    }

    // ---------- Validasi data edit dan pertahankan ID Location ----------
    if ($id > 0) {
        $table = $level === 'class' ? 'inpatient_class' : ($level === 'room' ? 'inpatient_room' : 'inpatient_bed');
        $primaryKey = $level === 'class' ? 'inpatientClassId' : ($level === 'room' ? 'inpatientRoomId' : 'inpatientBedId');
        $stmt = $Conn->prepare('SELECT satuSehatCode FROM ' . $table . ' WHERE ' . $primaryKey . ' = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            inpatientJson(['status' => 'error', 'message' => 'Data rawat inap tidak ditemukan.'], 404);
        }
        if ($generateLocation && $satuSehatCode === '') {
            $satuSehatCode = (string) ($existing['satuSehatCode'] ?? '');
        } elseif ($level === 'bed' && $satuSehatCode === '') {
            $satuSehatCode = (string) ($existing['satuSehatCode'] ?? '');
        }
    }

    $now = gmdate('Y-m-d H:i:s');
    $accountId = (int) $SessionIdAkses;
    $Conn->beginTransaction();

    // ---------- Tambah / edit ----------
    if ($level === 'class') {
        $exclude = isset($_POST['id']) ? ' AND inpatientClassId != :id' : '';
        foreach ([
            'inpatientClassCode' => 'inpatientClassCode',
            'satuSehatCode' => 'satuSehatCode',
            'inpatientClassName' => 'inpatientClassName'
        ] as $inputKey => $column) {
            $value = $inputKey === 'satuSehatCode' ? $satuSehatCode : ($inputKey === 'inpatientClassCode' ? $code : $name);
            if ($value === '' && $column === 'satuSehatCode') {
                continue;
            }
            $params = [':value' => $value];
            $sql = 'SELECT 1 FROM inpatient_class WHERE ' . $column . ' = :value' . $exclude . ' LIMIT 1';
            $stmt = $Conn->prepare($sql);
            if ($exclude !== '') {
                $params[':id'] = $id;
            }
            $stmt->execute($params);
            if ($stmt->fetch()) {
                inpatientJson(['status' => 'error', 'message' => 'Duplikat data ditemukan pada ' . $column . '.'], 409);
            }
        }
        if (isset($_POST['id'])) {
            if ($generateLocation && $satuSehatCode === '') {
                $satuSehatCode = inpatientCreateLocation($Conn, $code, $name, null, $status);
            }
            $stmt = $Conn->prepare('UPDATE inpatient_class SET inpatientClassCode = :code, satuSehatCode = :location, inpatientClassName = :name, status = :status, updateBy = :account, updatedAt = :now WHERE inpatientClassId = :id');
            $stmt->execute([':code' => $code, ':location' => $satuSehatCode ?: null, ':name' => $name, ':status' => $status, ':account' => $accountId, ':now' => $now, ':id' => $id]);
        } else {
            if ($generateLocation) {
                $satuSehatCode = inpatientCreateLocation($Conn, $code, $name, null, $status);
            }
            $stmt = $Conn->prepare('INSERT INTO inpatient_class (inpatientClassCode, satuSehatCode, inpatientClassName, status, createAt, updatedAt, createBy, updateBy) VALUES (:code, :location, :name, :status, :createAt, :updatedAt, :createBy, :updateBy)');
            $stmt->execute([':code' => $code, ':location' => $satuSehatCode ?: null, ':name' => $name, ':status' => $status, ':createAt' => $now, ':updatedAt' => $now, ':createBy' => $accountId, ':updateBy' => $accountId]);
        }
    } elseif ($level === 'room') {
        $exclude = isset($_POST['id']) ? ' AND inpatientRoomId != :id' : '';
        foreach ([
            'inpatientRoomCode' => $code,
            'satuSehatCode' => $satuSehatCode,
            'inpatientRoomName' => $name
        ] as $column => $value) {
            if ($value === '' && $column === 'satuSehatCode') {
                continue;
            }
            $params = [':value' => $value];
            $sql = 'SELECT 1 FROM inpatient_room WHERE ' . $column . ' = :value' . $exclude . ' LIMIT 1';
            $stmt = $Conn->prepare($sql);
            if ($exclude !== '') {
                $params[':id'] = $id;
            }
            $stmt->execute($params);
            if ($stmt->fetch()) {
                inpatientJson(['status' => 'error', 'message' => 'Duplikat data ditemukan pada ' . $column . '.'], 409);
            }
        }
        if (isset($_POST['id'])) {
            if ($generateLocation && $satuSehatCode === '') {
                if ($parentLocationId === null) {
                    inpatientJson(['status' => 'error', 'message' => 'ID Location kelas belum tersedia. Isi ID Location kelas terlebih dahulu.'], 422);
                }
                $satuSehatCode = inpatientCreateLocation($Conn, $code, $name, $parentLocationId, $status);
            }
            $stmt = $Conn->prepare('UPDATE inpatient_room SET inpatientClassId = :classId, inpatientRoomCode = :code, satuSehatCode = :location, inpatientRoomName = :name, status = :status, updateBy = :account, updateAt = :now WHERE inpatientRoomId = :id');
            $stmt->execute([':classId' => $classId, ':code' => $code, ':location' => $satuSehatCode ?: null, ':name' => $name, ':status' => $status, ':account' => $accountId, ':now' => $now, ':id' => $id]);
        } else {
            if ($generateLocation) {
                if ($parentLocationId === null) {
                    inpatientJson(['status' => 'error', 'message' => 'ID Location kelas belum tersedia. Isi ID Location kelas terlebih dahulu.'], 422);
                }
                $satuSehatCode = inpatientCreateLocation($Conn, $code, $name, $parentLocationId, $status);
            }
            $stmt = $Conn->prepare('INSERT INTO inpatient_room (inpatientClassId, inpatientRoomCode, satuSehatCode, inpatientRoomName, status, createAt, updateAt, createBy, updateBy) VALUES (:classId, :code, :location, :name, :status, :createAt, :updateAt, :createBy, :updateBy)');
            $stmt->execute([':classId' => $classId, ':code' => $code, ':location' => $satuSehatCode ?: null, ':name' => $name, ':status' => $status, ':createAt' => $now, ':updateAt' => $now, ':createBy' => $accountId, ':updateBy' => $accountId]);
        }
    } else {
        $exclude = isset($_POST['id']) ? ' AND inpatientBedId != :id' : '';
        foreach ([
            'inpatientBedCode' => $code,
            'satuSehatCode' => $satuSehatCode
        ] as $column => $value) {
            if ($value === '' && $column === 'satuSehatCode') {
                continue;
            }
            $params = [':value' => $value];
            $stmt = $Conn->prepare('SELECT 1 FROM inpatient_bed WHERE ' . $column . ' = :value' . $exclude . ' LIMIT 1');
            if ($exclude !== '') {
                $params[':id'] = $id;
            }
            $stmt->execute($params);
            if ($stmt->fetch()) {
                inpatientJson(['status' => 'error', 'message' => 'Duplikat data ditemukan pada ' . $column . '.'], 409);
            }
        }
        if (isset($_POST['id'])) {
            if ($satuSehatCode === '' && $generateLocation) {
                if ($parentLocationId === null) {
                    inpatientJson(['status' => 'error', 'message' => 'ID Location ruangan belum tersedia. Isi ID Location ruangan terlebih dahulu.'], 422);
                }
                $roomName = (string) $room['inpatientRoomName'];
                $satuSehatCode = inpatientCreateLocation($Conn, $code, 'Tempat Tidur ' . $code . ' - ' . $roomName, $parentLocationId, $status);
            }
            if ($satuSehatCode === '') {
                inpatientJson(['status' => 'error', 'message' => 'ID Location tempat tidur wajib diisi atau dibuat melalui SATUSEHAT.'], 422);
            }
            $stmt = $Conn->prepare('UPDATE inpatient_bed SET inpatientClassId = :classId, inpatientRoomId = :roomId, inpatientBedCode = :code, satuSehatCode = :location, genderPolicy = :gender, status = :status, updateBy = :account, updateAt = :now WHERE inpatientBedId = :id');
            $stmt->execute([':classId' => $classId, ':roomId' => $roomId, ':code' => $code, ':location' => $satuSehatCode, ':gender' => $gender, ':status' => $status, ':account' => $accountId, ':now' => $now, ':id' => $id]);
        } else {
            if ($generateLocation) {
                if ($parentLocationId === null) {
                    inpatientJson(['status' => 'error', 'message' => 'ID Location ruangan belum tersedia. Isi ID Location ruangan terlebih dahulu.'], 422);
                }
                $roomName = (string) $room['inpatientRoomName'];
                $satuSehatCode = inpatientCreateLocation($Conn, $code, 'Tempat Tidur ' . $code . ' - ' . $roomName, $parentLocationId, $status);
            }
            if ($satuSehatCode === '') {
                inpatientJson(['status' => 'error', 'message' => 'ID Location tempat tidur wajib diisi atau dibuat melalui SATUSEHAT.'], 422);
            }
            $stmt = $Conn->prepare('INSERT INTO inpatient_bed (inpatientClassId, inpatientRoomId, inpatientBedCode, satuSehatCode, genderPolicy, status, createAt, updateAt, createBy, updateBy) VALUES (:classId, :roomId, :code, :location, :gender, :status, :createAt, :updateAt, :createBy, :updateBy)');
            $stmt->execute([':classId' => $classId, ':roomId' => $roomId, ':code' => $code, ':location' => $satuSehatCode, ':gender' => $gender, ':status' => $status, ':createAt' => $now, ':updateAt' => $now, ':createBy' => $accountId, ':updateBy' => $accountId]);
        }
    }

    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, ($action === 'create' ? 'Create ' : 'Update ') . ucfirst($level));
    inpatientJson([
        'status' => 'success',
        'message' => isset($_POST['id']) ? 'Data berhasil diperbarui.' : 'Data berhasil ditambahkan.'
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Inpatient] Process error: ' . $exception->getMessage());
    $message = $exception instanceof RuntimeException
        ? $exception->getMessage()
        : 'Gagal menyimpan data rawat inap ke database.';
    inpatientJson(['status' => 'error', 'message' => $message], $exception instanceof RuntimeException ? 502 : 500);
}
