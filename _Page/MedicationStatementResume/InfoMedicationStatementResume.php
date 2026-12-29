<?php
/**
 * InfoMedicationStatementResume.php
 * Ringkasan data terpilih pada form tambah/edit medication statement (semua dalam alert-success):
 * - type=pasien    : informasi pasien
 * - type=kunjungan : informasi kunjungan
 * - type=nakes     : informasi tenaga kesehatan
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationStatementResumeHasAccess('Tambah Medication Statement') && !medicationStatementResumeHasAccess('Edit Medication Statement')) {
    http_response_code(403);
    exit('<div class="alert alert-danger mb-0 small">Sesi berakhir atau akses ditolak.</div>');
}

// ---------- Ambil Input ----------
$type = medicationStatementResumeInput('type');
$id = medicationStatementResumePostId('id');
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
    error_log('[Medication Statement Resume info ' . $type . '] ' . $exception->getMessage());
    $row = null;
}
if (!$row) {
    http_response_code(404);
    exit('<div class="alert alert-danger mb-0 small">Data tidak ditemukan.</div>');
}

// ---------- Baris informasi (nilai sudah aman HTML) ----------
$line = static function (string $label, string $value): string {
    return '<div><b>' . medicationStatementResumeEscape($label) . ':</b> ' . $value . '</div>';
};
$missingId = static function (string $value, string $message): string {
    return trim($value) !== '' ? medicationStatementResumeEscape($value) : '<span class="text-danger">' . medicationStatementResumeEscape($message) . '</span>';
};

if ($type === 'pasien') {
    echo '<div class="alert alert-success mb-0 small">'
        . $line('No.RM', medicationStatementResumeText($row['noMedicalRecord']))
        . $line('Nama', medicationStatementResumeText($row['name']))
        . $line('NIK', medicationStatementResumeEscape(medicationStatementResumeMaskNik($row['nik'])))
        . $line('Tanggal Lahir', medicationStatementResumeEscape(medicationStatementResumeFormatDay($row['birthDate'])))
        . $line('Jenis Kelamin', medicationStatementResumeEscape(medicationStatementResumeGenderLabel($row['gender'])))
        . $line('ID IHS', $missingId((string) $row['satuSehatCode'], 'Belum ada (wajib untuk kirim SATUSEHAT)'))
        . '</div>';
} elseif ($type === 'kunjungan') {
    echo '<div class="alert alert-success mb-0 small">'
        . $line('Kode Kunjungan', medicationStatementResumeText($row['EncounterCode']))
        . $line('Tanggal', medicationStatementResumeEscape(medicationStatementResumeFormatDate($row['registrationDatetime'])))
        . $line('Tujuan', medicationStatementResumeEscape(medicationStatementResumeDestinationLabel($row['destination'])) . (trim((string) $row['polyclinicName']) !== '' ? ' - ' . medicationStatementResumeEscape($row['polyclinicName']) : ''))
        . $line('Status', medicationStatementResumeText($row['status']))
        . $line('ID Encounter', $missingId((string) $row['satuSehatCode'], 'Belum ada (wajib untuk kirim SATUSEHAT)'))
        . '</div>';
} else {
    echo '<div class="alert alert-success mb-0 small">'
        . ((int) ($row['status'] ?? 1) === 0 ? '<div class="text-danger mb-1"><b>Tenaga kesehatan ini sudah dihapus.</b></div>' : '')
        . $line('Nama', medicationStatementResumeText($row['name']))
        . $line('Kategori', medicationStatementResumeText($row['medicalPersonelCategory']))
        . $line('NIK', medicationStatementResumeEscape(medicationStatementResumeMaskNik($row['nik'])))
        . $line('ID Practitioner', $missingId((string) $row['id_practitioner'], 'Belum ada (wajib untuk kirim SATUSEHAT, kecuali kategori Obat Berdasarkan Pernyataan Pasien)'))
        . '</div>';
}
exit;
