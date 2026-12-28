<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan jadwal dokter dengan validasi jam dan jadwal beririsan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!scheduleHasAccess('Update Schedule')) {
    scheduleJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

$id = filter_var($_POST['id_schedule'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    scheduleJson(['status' => 'error', 'message' => 'ID jadwal tidak valid.']);
}

try {
    if (!scheduleGetRecord((int)$id)) {
        scheduleJson(['status' => 'error', 'message' => 'Data jadwal tidak ditemukan.']);
    }

    // ---------- Validasi Input ----------
    $form = scheduleReadForm();
    if (isset($form['error'])) {
        scheduleJson(['status' => 'error', 'message' => $form['error']]);
    }
    $data = $form['data'];

    // ---------- Validasi Jadwal Beririsan (kecuali jadwal ini sendiri) ----------
    $overlap = scheduleFindOverlap($data, (int)$id);
    if ($overlap) {
        scheduleJson(['status' => 'error', 'message' => scheduleOverlapMessage($overlap, $data['dayName'])]);
    }

    // ---------- Proses Simpan ----------
    $stmt = $Conn->prepare(
        'UPDATE schedule
         SET medicalPersonelId = :doctorId, polyclinicId = :polyclinicId, dayName = :dayName,
             timeStart = :timeStart, timeFinish = :timeFinish,
             quotaAssurance = :quotaAssurance, quotaGeneral = :quotaGeneral,
             updateAt = :updateAt, updateBy = :updateBy
         WHERE scheduleId = :id'
    );
    $stmt->bindValue(':doctorId', $data['doctorId'], PDO::PARAM_INT);
    $stmt->bindValue(':polyclinicId', $data['polyclinicId'], PDO::PARAM_INT);
    $stmt->bindValue(':dayName', $data['dayName'], PDO::PARAM_STR);
    $stmt->bindValue(':timeStart', $data['timeStart'], PDO::PARAM_STR);
    $stmt->bindValue(':timeFinish', $data['timeFinish'], PDO::PARAM_STR);
    $stmt->bindValue(':quotaAssurance', $data['quotaAssurance'], $data['quotaAssurance'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':quotaGeneral', $data['quotaGeneral'], $data['quotaGeneral'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':updateAt', gmdate('Y-m-d H:i:s'), PDO::PARAM_STR);
    $stmt->bindValue(':updateBy', (int)$SessionIdAkses, PDO::PARAM_INT);
    $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
    $stmt->execute();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Schedule');
    scheduleJson(['status' => 'success', 'message' => 'Jadwal dokter berhasil diperbarui.']);
} catch (Throwable $exception) {
    error_log('[Schedule update] ' . $exception->getMessage());
    scheduleJson(['status' => 'error', 'message' => 'Gagal memperbarui jadwal dokter.']);
}
