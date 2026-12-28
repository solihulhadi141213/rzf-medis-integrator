<?php
/**
 * InfoCarePlanResume.php
 * Ringkasan data terpilih pada form tambah/edit rencana perawatan:
 * - type=pasien    : alert-success informasi pasien
 * - type=kunjungan : alert-success informasi kunjungan
 * - type=nakes     : alert-secondary informasi tenaga kesehatan
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanResumeHasAccess('Create Care Plan') && !carePlanResumeHasAccess('Update Care Plan')) {
    http_response_code(403);
    exit('<div class="alert alert-danger mb-0 small">Sesi berakhir atau akses ditolak.</div>');
}

// ---------- Ambil Input ----------
$type = carePlanResumeInput('type');
$id = carePlanResumePostId('id');
if ($id < 1 || !in_array($type, ['pasien', 'kunjungan', 'nakes'], true)) {
    http_response_code(422);
    exit('<div class="alert alert-danger mb-0 small">Data yang diminta tidak valid.</div>');
}

// ---------- Ambil Data ----------
try {
    if ($type === 'pasien') {
        $stmt = $Conn->prepare('SELECT noMedicalRecord, name, nik, gender, birthDate, satuSehatCode FROM patient WHERE patientId = :id LIMIT 1');
    } elseif ($type === 'kunjungan') {
        $stmt = $Conn->prepare(
            'SELECT e.EncounterCode, e.registrationDatetime, e.destination, e.status, e.satuSehatCode, pc.polyclinicName
             FROM encounter e LEFT JOIN polyclinic pc ON pc.polyclinicId = e.polyclinicId
             WHERE e.encounterId = :id LIMIT 1'
        );
    } else {
        $stmt = $Conn->prepare('SELECT name, nik, medicalPersonelCategory, id_practitioner, status FROM medical_personel WHERE medicalPersonelId = :id LIMIT 1');
    }
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $exception) {
    error_log('[Care Plan Resume info ' . $type . '] ' . $exception->getMessage());
    $row = null;
}
if (!$row) {
    http_response_code(404);
    exit('<div class="alert alert-danger mb-0 small">Data tidak ditemukan.</div>');
}

// ---------- Baris informasi (nilai sudah aman HTML) ----------
$line = static function (string $label, string $value): string {
    return '<div><b>' . carePlanResumeEscape($label) . ':</b> ' . $value . '</div>';
};
$missingId = static function (string $value, string $message): string {
    return trim($value) !== '' ? carePlanResumeEscape($value) : '<span class="text-danger">' . carePlanResumeEscape($message) . '</span>';
};

if ($type === 'pasien') {
    echo '<div class="alert alert-success mb-0 small">'
        . $line('No.RM', carePlanResumeText($row['noMedicalRecord']))
        . $line('Nama', carePlanResumeText($row['name']))
        . $line('NIK', carePlanResumeEscape(carePlanResumeMaskNik($row['nik'])))
        . $line('Tanggal Lahir', carePlanResumeEscape(carePlanResumeFormatDay($row['birthDate'])))
        . $line('Jenis Kelamin', carePlanResumeEscape(carePlanResumeGenderLabel($row['gender'])))
        . $line('ID IHS', $missingId((string) $row['satuSehatCode'], 'Belum ada (wajib untuk kirim SATUSEHAT)'))
        . '</div>';
} elseif ($type === 'kunjungan') {
    echo '<div class="alert alert-success mb-0 small">'
        . $line('Kode Kunjungan', carePlanResumeText($row['EncounterCode']))
        . $line('Tanggal', carePlanResumeEscape(carePlanResumeFormatDate($row['registrationDatetime'])))
        . $line('Tujuan', carePlanResumeEscape(carePlanResumeDestinationLabel($row['destination'])) . (trim((string) $row['polyclinicName']) !== '' ? ' - ' . carePlanResumeEscape($row['polyclinicName']) : ''))
        . $line('Status', carePlanResumeText($row['status']))
        . $line('ID Encounter', $missingId((string) $row['satuSehatCode'], 'Belum ada (wajib untuk kirim SATUSEHAT)'))
        . '</div>';
} else {
    echo '<div class="alert alert-secondary mb-0 small">'
        . ((int) ($row['status'] ?? 1) === 0 ? '<div class="text-danger mb-1"><b>Tenaga kesehatan ini sudah dihapus.</b></div>' : '')
        . $line('Nama', carePlanResumeText($row['name']))
        . $line('Kategori', carePlanResumeText($row['medicalPersonelCategory']))
        . $line('NIK', carePlanResumeEscape(carePlanResumeMaskNik($row['nik'])))
        . $line('ID Practitioner', $missingId((string) $row['id_practitioner'], 'Belum ada (wajib untuk kirim SATUSEHAT)'))
        . '</div>';
}
exit;
