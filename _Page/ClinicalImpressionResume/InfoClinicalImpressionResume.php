<?php
/**
 * InfoClinicalImpressionResume.php
 * Ringkasan data terpilih pada form tambah/edit clinical impression:
 * - type=pasien    : alert-success informasi pasien
 * - type=kunjungan : alert-success informasi kunjungan
 * - type=nakes     : alert-secondary informasi tenaga kesehatan
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionResumeHasAccess('Tambah Clinical Impression Resume') && !clinicalImpressionResumeHasAccess('Edit Clinical Impression Resume')) {
    http_response_code(403);
    exit('<div class="alert alert-danger mb-0 small">Sesi berakhir atau akses ditolak.</div>');
}

// ---------- Ambil Input ----------
$type = clinicalImpressionResumeInput('type');
$id = clinicalImpressionResumePostId('id');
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
    error_log('[Clinical Impression Resume info ' . $type . '] ' . $exception->getMessage());
    $row = null;
}
if (!$row) {
    http_response_code(404);
    exit('<div class="alert alert-danger mb-0 small">Data tidak ditemukan.</div>');
}

// ---------- Baris informasi (nilai sudah aman HTML) ----------
$line = static function (string $label, string $value): string {
    return '<div><b>' . clinicalImpressionResumeEscape($label) . ':</b> ' . $value . '</div>';
};
$missingId = static function (string $value, string $message): string {
    return trim($value) !== '' ? clinicalImpressionResumeEscape($value) : '<span class="text-danger">' . clinicalImpressionResumeEscape($message) . '</span>';
};

if ($type === 'pasien') {
    echo '<div class="alert alert-success mb-0 small">'
        . $line('No.RM', clinicalImpressionResumeText($row['noMedicalRecord']))
        . $line('Nama', clinicalImpressionResumeText($row['name']))
        . $line('NIK', clinicalImpressionResumeEscape(clinicalImpressionResumeMaskNik($row['nik'])))
        . $line('Tanggal Lahir', clinicalImpressionResumeEscape(clinicalImpressionResumeFormatDay($row['birthDate'])))
        . $line('Jenis Kelamin', clinicalImpressionResumeEscape(clinicalImpressionResumeGenderLabel($row['gender'])))
        . $line('ID IHS', $missingId((string) $row['satuSehatCode'], 'Belum ada (wajib untuk kirim SATUSEHAT)'))
        . '</div>';
} elseif ($type === 'kunjungan') {
    echo '<div class="alert alert-success mb-0 small">'
        . $line('Kode Kunjungan', clinicalImpressionResumeText($row['EncounterCode']))
        . $line('Tanggal', clinicalImpressionResumeEscape(clinicalImpressionResumeFormatDate($row['registrationDatetime'])))
        . $line('Tujuan', clinicalImpressionResumeEscape(clinicalImpressionResumeDestinationLabel($row['destination'])) . (trim((string) $row['polyclinicName']) !== '' ? ' - ' . clinicalImpressionResumeEscape($row['polyclinicName']) : ''))
        . $line('Status', clinicalImpressionResumeText($row['status']))
        . $line('ID Encounter', $missingId((string) $row['satuSehatCode'], 'Belum ada (wajib untuk kirim SATUSEHAT)'))
        . '</div>';
} else {
    echo '<div class="alert alert-secondary mb-0 small">'
        . ((int) ($row['status'] ?? 1) === 0 ? '<div class="text-danger mb-1"><b>Tenaga kesehatan ini sudah dihapus.</b></div>' : '')
        . $line('Nama', clinicalImpressionResumeText($row['name']))
        . $line('Kategori', clinicalImpressionResumeText($row['medicalPersonelCategory']))
        . $line('NIK', clinicalImpressionResumeEscape(clinicalImpressionResumeMaskNik($row['nik'])))
        . $line('ID Practitioner', $missingId((string) $row['id_practitioner'], 'Belum ada (wajib untuk kirim SATUSEHAT)'))
        . '</div>';
}
exit;
