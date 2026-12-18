<?php
/**
 * FormInpatient.php
 * Menyediakan formulir tambah, edit, detail, dan hapus data rawat inap.
 */

require_once __DIR__ . '/Common.php';

$level = trim((string) ($_GET['level'] ?? ''));
$action = trim((string) ($_GET['action'] ?? 'add'));
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
$id = $id !== false ? (int) $id : 0;
$classId = filter_var($_GET['class_id'] ?? 0, FILTER_VALIDATE_INT);
$classId = $classId !== false ? (int) $classId : 0;
$roomId = filter_var($_GET['room_id'] ?? 0, FILTER_VALIDATE_INT);
$roomId = $roomId !== false ? (int) $roomId : 0;

if (!in_array($level, ['class', 'room', 'bed'], true) || !in_array($action, ['add', 'edit', 'detail', 'delete'], true)) {
    http_response_code(400);
    echo '<div class="alert alert-danger mb-0">Parameter formulir tidak valid.</div>';
    exit;
}

$record = $action === 'add' ? null : inpatientRecord($level, $id);
if ($action !== 'add' && !$record) {
    http_response_code(404);
    echo '<div class="alert alert-danger mb-0">Data tidak ditemukan.</div>';
    exit;
}

$csrf = inpatientEscape(inpatientCsrfToken());
$formId = $action === 'add' ? 'ProsesTambahInpatient' : ($action === 'edit' ? 'ProsesEditInpatient' : '');

if ($action === 'detail') {
    echo '<dl class="row mb-0">';
    if ($level === 'class') {
        echo '<dt class="col-4">Kode Kelas</dt><dd class="col-8">' . inpatientEscape($record['inpatientClassCode']) . '</dd>';
        echo '<dt class="col-4">Nama Kelas</dt><dd class="col-8">' . inpatientEscape($record['inpatientClassName']) . '</dd>';
        echo '<dt class="col-4">ID Location</dt><dd class="col-8">' . inpatientEscape($record['satuSehatCode']) . '</dd>';
    } elseif ($level === 'room') {
        echo '<dt class="col-4">Kode Ruangan</dt><dd class="col-8">' . inpatientEscape($record['inpatientRoomCode']) . '</dd>';
        echo '<dt class="col-4">Nama Ruangan</dt><dd class="col-8">' . inpatientEscape($record['inpatientRoomName']) . '</dd>';
        echo '<dt class="col-4">Kelas</dt><dd class="col-8">' . inpatientEscape($record['inpatientClassName']) . '</dd>';
        echo '<dt class="col-4">ID Location</dt><dd class="col-8">' . inpatientEscape($record['satuSehatCode']) . '</dd>';
    } else {
        echo '<dt class="col-4">Kode Tempat Tidur</dt><dd class="col-8">' . inpatientEscape($record['inpatientBedCode']) . '</dd>';
        echo '<dt class="col-4">Nama Tempat Tidur</dt><dd class="col-8">' . inpatientEscape('Tempat Tidur ' . $record['inpatientBedCode'] . ' - ' . $record['inpatientRoomName']) . '</dd>';
        echo '<dt class="col-4">Ruangan</dt><dd class="col-8">' . inpatientEscape($record['inpatientRoomName']) . '</dd>';
        echo '<dt class="col-4">Gender</dt><dd class="col-8">' . inpatientEscape($record['genderPolicy']) . '</dd>';
        echo '<dt class="col-4">ID Location</dt><dd class="col-8">' . inpatientEscape($record['satuSehatCode']) . '</dd>';
    }
    echo '<dt class="col-4">Status</dt><dd class="col-8">' . ((int) $record['status'] === 1 ? 'Aktif' : 'Tidak Aktif') . '</dd>';
    echo '<dt class="col-4">Dibuat Oleh</dt><dd class="col-8">' . inpatientEscape($record['createdName'] ?? '-') . '</dd>';
    echo '<dt class="col-4">Waktu Dibuat</dt><dd class="col-8">' . inpatientEscape(inpatientFormatTime($record['createAt'])) . '</dd>';
    echo '<dt class="col-4">Diubah Oleh</dt><dd class="col-8">' . inpatientEscape($record['updatedName'] ?? '-') . '</dd>';
    $updateTime = $record['updatedAt'] ?? ($record['updateAt'] ?? null);
    echo '<dt class="col-4">Waktu Diubah</dt><dd class="col-8">' . inpatientEscape(inpatientFormatTime($updateTime)) . '</dd>';
    echo '</dl>';
    exit;
}

if ($action === 'delete') {
    echo '<div id="inpatient_delete_detail">';
    if ($level === 'class') {
        echo '<dl class="row mb-0"><dt class="col-4">Kode</dt><dd class="col-8">' . inpatientEscape($record['inpatientClassCode']) . '</dd><dt class="col-4">Nama</dt><dd class="col-8">' . inpatientEscape($record['inpatientClassName']) . '</dd></dl>';
    } elseif ($level === 'room') {
        echo '<dl class="row mb-0"><dt class="col-4">Kode</dt><dd class="col-8">' . inpatientEscape($record['inpatientRoomCode']) . '</dd><dt class="col-4">Nama</dt><dd class="col-8">' . inpatientEscape($record['inpatientRoomName']) . '</dd></dl>';
    } else {
        echo '<dl class="row mb-0"><dt class="col-4">Kode</dt><dd class="col-8">' . inpatientEscape($record['inpatientBedCode']) . '</dd><dt class="col-4">Ruangan</dt><dd class="col-8">' . inpatientEscape($record['inpatientRoomName']) . '</dd></dl>';
    }
    echo '</div>';
    echo '<form id="ProsesHapusInpatient" autocomplete="off">';
    echo '<input type="hidden" name="csrf_token" value="' . $csrf . '">';
    echo '<input type="hidden" name="level" value="' . inpatientEscape($level) . '">';
    echo '<input type="hidden" name="id" value="' . $id . '">';
    echo '<div class="alert alert-danger mt-3 mb-0">Data yang sudah Dihapus Tidak Bisa Dikembalikan Lagi. Apakah Anda Yakin Akan Menghapus Data Ini?</div>';
    echo '<div id="NotifikasiHapusInpatient" class="mt-3"></div>';
    echo '</form>';
    exit;
}

echo '<form id="' . $formId . '" autocomplete="off">';
echo '<input type="hidden" name="csrf_token" value="' . $csrf . '">';
echo '<input type="hidden" name="level" value="' . inpatientEscape($level) . '">';
if ($action === 'edit') {
    echo '<input type="hidden" name="id" value="' . $id . '">';
}

if ($level === 'class') {
    $code = $action === 'edit' ? $record['inpatientClassCode'] : '';
    $name = $action === 'edit' ? $record['inpatientClassName'] : '';
    $location = $action === 'edit' ? ($record['satuSehatCode'] ?? '') : '';
    $status = $action === 'edit' ? (int) $record['status'] : 1;
    echo '<div class="mb-3"><label class="form-label" for="inpatient_class_code">Kode Kelas <span class="text-danger">*</span></label><div class="input-group"><input type="text" class="form-control" id="inpatient_class_code" name="inpatientClassCode" maxlength="20" required value="' . inpatientEscape($code) . '"><button type="button" class="btn btn-outline-secondary inpatient-generate-code" data-prefix="KLS"><i class="bi bi-shuffle me-1"></i>Generate Kode Otomatis</button></div></div>';
    echo '<div class="mb-3"><label class="form-label" for="inpatient_class_name">Nama Kelas <span class="text-danger">*</span></label><input type="text" class="form-control" id="inpatient_class_name" name="inpatientClassName" maxlength="100" required value="' . inpatientEscape($name) . '"></div>';
} elseif ($level === 'room') {
    $code = $action === 'edit' ? $record['inpatientRoomCode'] : '';
    $name = $action === 'edit' ? $record['inpatientRoomName'] : '';
    $location = $action === 'edit' ? ($record['satuSehatCode'] ?? '') : '';
    $status = $action === 'edit' ? (int) $record['status'] : 1;
    echo '<div class="mb-3"><label class="form-label" for="inpatient_room_class">Kelas Rawat Inap <span class="text-danger">*</span></label><select class="form-select" id="inpatient_room_class" name="inpatientClassId" required>';
    $stmt = $Conn->prepare('SELECT inpatientClassId, inpatientClassName FROM inpatient_class WHERE status = 1 ORDER BY inpatientClassName ASC');
    $stmt->execute();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $class) {
        $selectedId = $action === 'edit' ? (int) $record['inpatientClassId'] : $classId;
        $selected = (int) $class['inpatientClassId'] === $selectedId ? ' selected' : '';
        echo '<option value="' . (int) $class['inpatientClassId'] . '"' . $selected . '>' . inpatientEscape($class['inpatientClassName']) . '</option>';
    }
    echo '</select></div>';
    echo '<div class="mb-3"><label class="form-label" for="inpatient_room_code">Kode Ruangan <span class="text-danger">*</span></label><div class="input-group"><input type="text" class="form-control" id="inpatient_room_code" name="inpatientRoomCode" maxlength="20" required value="' . inpatientEscape($code) . '"><button type="button" class="btn btn-outline-secondary inpatient-generate-code" data-prefix="ROOM"><i class="bi bi-shuffle me-1"></i>Generate Kode Otomatis</button></div></div>';
    echo '<div class="mb-3"><label class="form-label" for="inpatient_room_name">Nama Ruangan <span class="text-danger">*</span></label><input type="text" class="form-control" id="inpatient_room_name" name="inpatientRoomName" maxlength="100" required value="' . inpatientEscape($name) . '"></div>';
} else {
    $code = $action === 'edit' ? $record['inpatientBedCode'] : '';
    $location = $action === 'edit' ? ($record['satuSehatCode'] ?? '') : '';
    $gender = $action === 'edit' ? $record['genderPolicy'] : 'Unisex';
    $status = $action === 'edit' ? (int) $record['status'] : 1;
    echo '<div class="mb-3"><label class="form-label" for="inpatient_bed_room">Ruang Rawat <span class="text-danger">*</span></label><select class="form-select" id="inpatient_bed_room" name="inpatientRoomId" required>';
    $stmt = $Conn->prepare('SELECT ir.inpatientRoomId, ir.inpatientRoomName, ic.inpatientClassName
                            FROM inpatient_room AS ir
                            INNER JOIN inpatient_class AS ic ON ic.inpatientClassId = ir.inpatientClassId
                            WHERE ir.status = 1
                            ORDER BY ic.inpatientClassName ASC, ir.inpatientRoomName ASC');
    $stmt->execute();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $room) {
        $selectedId = $action === 'edit' ? (int) $record['inpatientRoomId'] : $roomId;
        $selected = (int) $room['inpatientRoomId'] === $selectedId ? ' selected' : '';
        echo '<option value="' . (int) $room['inpatientRoomId'] . '"' . $selected . '>' . inpatientEscape($room['inpatientClassName'] . ' - ' . $room['inpatientRoomName']) . '</option>';
    }
    echo '</select></div>';
    echo '<div class="mb-3"><label class="form-label" for="inpatient_bed_code">Kode Tempat Tidur <span class="text-danger">*</span></label><div class="input-group"><input type="text" class="form-control" id="inpatient_bed_code" name="inpatientBedCode" maxlength="50" required value="' . inpatientEscape($code) . '"><button type="button" class="btn btn-outline-secondary inpatient-generate-code" data-prefix="BED"><i class="bi bi-shuffle me-1"></i>Generate Kode Otomatis</button></div></div>';
    echo '<div class="mb-3"><label class="form-label" for="inpatient_bed_gender">Gender Policy <span class="text-danger">*</span></label><select class="form-select" id="inpatient_bed_gender" name="genderPolicy" required>';
    foreach (['Male', 'Female', 'Unisex'] as $policy) {
        echo '<option value="' . $policy . '"' . ($gender === $policy ? ' selected' : '') . '>' . $policy . '</option>';
    }
    echo '</select></div>';
}

echo '<div class="mb-3"><label class="form-label" for="inpatient_' . $level . '_location">ID Location</label><input type="text" class="form-control" id="inpatient_' . $level . '_location" name="satuSehatCode" maxlength="50" value="' . inpatientEscape($location) . '"><div class="form-check mt-2"><input class="form-check-input inpatient_generate_location" type="checkbox" id="inpatient_generate_location_' . $level . '" name="generateLocation" value="1"><label class="form-check-label" for="inpatient_generate_location_' . $level . '">Generate ID Location dari SatuSehat</label></div></div>';
echo '<div class="mb-3"><label class="form-label" for="inpatient_' . $level . '_status">Status</label><select class="form-select" id="inpatient_' . $level . '_status" name="status"><option value="1"' . ($status === 1 ? ' selected' : '') . '>Aktif</option><option value="0"' . ($status === 0 ? ' selected' : '') . '>Tidak Aktif</option></select></div>';
echo '<div id="' . ($action === 'add' ? 'NotifikasiTambahInpatient' : 'NotifikasiEditInpatient') . '"></div>';
echo '</form>';
