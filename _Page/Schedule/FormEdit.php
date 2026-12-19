<?php
/**
 * FormEdit.php
 * Menampilkan form edit jadwal dokter (tampilan vertikal).
 * Poliklinik dan dokter memakai Select2; opsi terpilih dirender dari database.
 */

require_once __DIR__ . '/Common.php';

if (!scheduleHasAccess('Update Schedule')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['id_schedule'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? scheduleGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data jadwal tidak ditemukan.</div>';
    exit;
}
?>
<input type="hidden" name="id_schedule" value="<?= (int)$data['scheduleId'] ?>">

<div class="mb-3">
    <label class="form-label" for="poliklinik_edit">Poliklinik <span class="text-danger">*</span></label>
    <select name="id_poliklinik" id="poliklinik_edit" class="form-control select2-poliklinik" required>
        <option value="<?= (int)$data['polyclinicId'] ?>" selected>
            <?= scheduleEscape($data['polyclinicName'] . ' (' . $data['polyclinicCode'] . ')') ?>
        </option>
    </select>
</div>

<div class="mb-3">
    <label class="form-label" for="dokter_edit">Dokter <span class="text-danger">*</span></label>
    <select name="id_dokter" id="dokter_edit" class="form-control select2-dokter" required>
        <option value="<?= (int)$data['medicalPersonelId'] ?>" selected>
            <?= scheduleEscape($data['doctorName'] . ' - ' . $data['medicalPersonelCategory'] . ' (' . $data['medicalPersonelCode'] . ')') ?>
        </option>
    </select>
</div>

<div class="mb-3">
    <label class="form-label" for="hari_edit">Hari <span class="text-danger">*</span></label>
    <select name="hari" id="hari_edit" class="form-select" required>
        <?php foreach (SCHEDULE_DAYS as $dayName => $day): ?>
            <option value="<?= scheduleEscape($dayName) ?>" <?= $data['dayName'] === $dayName ? 'selected' : '' ?>><?= scheduleEscape($day['label']) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<div class="mb-3">
    <label class="form-label" for="jam_mulai_edit">Jam Mulai <span class="text-danger">*</span></label>
    <input type="time" name="jam_mulai" id="jam_mulai_edit" class="form-control" required value="<?= scheduleEscape(scheduleTime($data['timeStart'])) ?>">
</div>

<div class="mb-3">
    <label class="form-label" for="jam_selesai_edit">Jam Selesai <span class="text-danger">*</span></label>
    <input type="time" name="jam_selesai" id="jam_selesai_edit" class="form-control" required value="<?= scheduleEscape(scheduleTime($data['timeFinish'])) ?>">
</div>

<div class="mb-3">
    <label class="form-label" for="kuota_asuransi_edit">Kuota Asuransi</label>
    <input type="number" name="kuota_asuransi" id="kuota_asuransi_edit" class="form-control" min="0" step="1" value="<?= scheduleEscape($data['quotaAssurance']) ?>">
</div>

<div class="mb-3">
    <label class="form-label" for="kuota_umum_edit">Kuota Umum</label>
    <input type="number" name="kuota_umum" id="kuota_umum_edit" class="form-control" min="0" step="1" value="<?= scheduleEscape($data['quotaGeneral']) ?>">
</div>
