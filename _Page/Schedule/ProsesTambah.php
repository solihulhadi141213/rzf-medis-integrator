<?php
/**
 * ProsesTambah.php
 * Memproses penambahan jadwal dokter baru dengan validasi jam dan jadwal beririsan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!scheduleHasAccess('Create Schedule')) {
    scheduleJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

try {
    // ---------- Validasi Input ----------
    $form = scheduleReadForm();
    if (isset($form['error'])) {
        scheduleJson(['status' => 'error', 'message' => $form['error']]);
    }
    $data = $form['data'];

    // ---------- Validasi Jadwal Beririsan ----------
    $overlap = scheduleFindOverlap($data);
    if ($overlap) {
        scheduleJson(['status' => 'error', 'message' => scheduleOverlapMessage($overlap, $data['dayName'])]);
    }

    // ---------- Proses Simpan ----------
    $now  = gmdate('Y-m-d H:i:s');
    $stmt = $Conn->prepare(
        'INSERT INTO schedule (medicalPersonelId, polyclinicId, dayName, timeStart, timeFinish, quotaAssurance, quotaGeneral, createAt, updateAt, createBy, updateBy)
         VALUES (:doctorId, :polyclinicId, :dayName, :timeStart, :timeFinish, :quotaAssurance, :quotaGeneral, :createAt, :updateAt, :createBy, :updateBy)'
    );
    $stmt->bindValue(':doctorId', $data['doctorId'], PDO::PARAM_INT);
    $stmt->bindValue(':polyclinicId', $data['polyclinicId'], PDO::PARAM_INT);
    $stmt->bindValue(':dayName', $data['dayName'], PDO::PARAM_STR);
    $stmt->bindValue(':timeStart', $data['timeStart'], PDO::PARAM_STR);
    $stmt->bindValue(':timeFinish', $data['timeFinish'], PDO::PARAM_STR);
    $stmt->bindValue(':quotaAssurance', $data['quotaAssurance'], $data['quotaAssurance'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':quotaGeneral', $data['quotaGeneral'], $data['quotaGeneral'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':createAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':updateAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':createBy', (int)$SessionIdAkses, PDO::PARAM_INT);
    $stmt->bindValue(':updateBy', (int)$SessionIdAkses, PDO::PARAM_INT);
    $stmt->execute();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Schedule');
    scheduleJson(['status' => 'success', 'message' => 'Jadwal dokter berhasil ditambahkan.']);
} catch (Throwable $exception) {
    error_log('[Schedule create] ' . $exception->getMessage());
    scheduleJson(['status' => 'error', 'message' => 'Gagal menyimpan jadwal dokter.']);
}
