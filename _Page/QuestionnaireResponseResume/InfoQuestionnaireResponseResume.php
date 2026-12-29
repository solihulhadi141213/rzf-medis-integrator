<?php
/**
 * InfoQuestionnaireResponseResume.php
 * Ringkasan data terpilih pada form tambah/edit questionnaire response (semua dalam alert-success):
 * - type=pasien    : informasi pasien
 * - type=kunjungan : informasi kunjungan
 * - type=nakes     : informasi tenaga kesehatan
 * - type=kuesioner : informasi kuesioner (sumber, kode, jumlah pertanyaan)
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireResponseResumeHasAccess('Tambah Questionnaire Response') && !questionnaireResponseResumeHasAccess('Edit Questionnaire Response')) {
    http_response_code(403);
    exit('<div class="alert alert-danger mb-0 small">Sesi berakhir atau akses ditolak.</div>');
}

// ---------- Ambil Input ----------
$type = questionnaireResponseResumeInput('type');
$id = questionnaireResponseResumePostId('id');
if ($id < 1 || !in_array($type, ['pasien', 'kunjungan', 'nakes', 'kuesioner'], true)) {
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
    } elseif ($type === 'kuesioner') {
        $stmt = $Conn->prepare(
            'SELECT q.questionnaireSource, q.questionnaireCode, q.questionnaireUrl, q.questionnaireTitle, q.questionnaireVersion, q.status,
                    (SELECT COUNT(*) FROM questionnaire_item i WHERE i.id_questionnaire = q.id_questionnaire AND i.itemType NOT IN (\'group\', \'display\')) AS questionCount
             FROM questionnaire q WHERE q.id_questionnaire = :id LIMIT 1'
        );
    } else {
        $stmt = $Conn->prepare('SELECT name, nik, medicalPersonelCategory, id_practitioner, status FROM medical_personel WHERE medicalPersonelId = :id LIMIT 1');
    }
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume info ' . $type . '] ' . $exception->getMessage());
    $row = null;
}
if (!$row) {
    http_response_code(404);
    exit('<div class="alert alert-danger mb-0 small">Data tidak ditemukan.</div>');
}

// ---------- Baris informasi (nilai sudah aman HTML) ----------
$line = static function (string $label, string $value): string {
    return '<div><b>' . questionnaireResponseResumeEscape($label) . ':</b> ' . $value . '</div>';
};
$missingId = static function (string $value, string $message): string {
    return trim($value) !== '' ? questionnaireResponseResumeEscape($value) : '<span class="text-danger">' . questionnaireResponseResumeEscape($message) . '</span>';
};

if ($type === 'pasien') {
    echo '<div class="alert alert-success mb-0 small">'
        . $line('No.RM', questionnaireResponseResumeText($row['noMedicalRecord']))
        . $line('Nama', questionnaireResponseResumeText($row['name']))
        . $line('NIK', questionnaireResponseResumeEscape(questionnaireResponseResumeMaskNik($row['nik'])))
        . $line('Tanggal Lahir', questionnaireResponseResumeEscape(questionnaireResponseResumeFormatDay($row['birthDate'])))
        . $line('Jenis Kelamin', questionnaireResponseResumeEscape(questionnaireResponseResumeGenderLabel($row['gender'])))
        . $line('ID IHS', $missingId((string) $row['satuSehatCode'], 'Belum ada (wajib untuk kirim SATUSEHAT)'))
        . '</div>';
} elseif ($type === 'kunjungan') {
    echo '<div class="alert alert-success mb-0 small">'
        . $line('Kode Kunjungan', questionnaireResponseResumeText($row['EncounterCode']))
        . $line('Tanggal', questionnaireResponseResumeEscape(questionnaireResponseResumeFormatDate($row['registrationDatetime'])))
        . $line('Tujuan', questionnaireResponseResumeEscape(questionnaireResponseResumeDestinationLabel($row['destination'])) . (trim((string) $row['polyclinicName']) !== '' ? ' - ' . questionnaireResponseResumeEscape($row['polyclinicName']) : ''))
        . $line('Status', questionnaireResponseResumeText($row['status']))
        . $line('ID Encounter', $missingId((string) $row['satuSehatCode'], 'Belum ada (wajib untuk kirim SATUSEHAT)'))
        . '</div>';
} elseif ($type === 'kuesioner') {
    $isKemenkes = $row['questionnaireSource'] === 'Kemenkes';
    echo '<div class="alert alert-success mb-0 small">'
        . $line('Judul', questionnaireResponseResumeText($row['questionnaireTitle']))
        . $line('Sumber', questionnaireResponseResumeQuestionnaireSourceBadge($row['questionnaireSource']))
        . $line('Kode', questionnaireResponseResumeText($row['questionnaireCode']))
        . ($isKemenkes ? $line('URL', questionnaireResponseResumeText($row['questionnaireUrl'])) : '')
        . $line('Versi', questionnaireResponseResumeText($row['questionnaireVersion']))
        . $line('Jumlah Pertanyaan', number_format((int) $row['questionCount'], 0, ',', '.'))
        . $line('SATUSEHAT', $isKemenkes ? 'Dapat dikirim ke SATUSEHAT' : 'Hanya disimpan lokal')
        . '</div>';
} else {
    echo '<div class="alert alert-success mb-0 small">'
        . ((int) ($row['status'] ?? 1) === 0 ? '<div class="text-danger mb-1"><b>Tenaga kesehatan ini sudah dihapus.</b></div>' : '')
        . $line('Nama', questionnaireResponseResumeText($row['name']))
        . $line('Kategori', questionnaireResponseResumeText($row['medicalPersonelCategory']))
        . $line('NIK', questionnaireResponseResumeEscape(questionnaireResponseResumeMaskNik($row['nik'])))
        . $line('ID Practitioner', $missingId((string) $row['id_practitioner'], 'Belum ada (wajib untuk kirim SATUSEHAT bila tenaga kesehatan dipilih)'))
        . '</div>';
}
exit;
