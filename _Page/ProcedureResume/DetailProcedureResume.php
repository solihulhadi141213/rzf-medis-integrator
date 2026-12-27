<?php
/**
 * DetailProcedureResume.php
 * Isi modal detail tindakan: pasien, kunjungan, tindakan, daftar performer, status, dan metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = procedureResumeLoadForFragment('Detail Procedure');
$text = static fn($value): string => procedureResumeText($value);
try {
    $performers = procedureResumePerformers((int) $data['procedureId']);
} catch (Throwable $exception) {
    error_log('[Procedure Resume detail performers] ' . $exception->getMessage());
    $performers = null;
}

procedureResumeRenderSection('Informasi Pasien');
procedureResumeRenderRows([
    'No.RM'         => $text($data['noMedicalRecord']),
    'ID IHS Pasien' => $text($data['patientIhs']),
    'NIK'           => $text($data['patientNik']),
    'Nama Pasien'   => $text($data['patientName']),
    'Gender'        => procedureResumeEscape(procedureResumeGenderLabel($data['patientGender'])),
    'Tanggal Lahir' => procedureResumeEscape(($date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $data['patientBirthDate'])) ? $date->format('d/m/Y') : '-'),
]);

procedureResumeRenderSection('Informasi Kunjungan');
procedureResumeRenderRows([
    'Kode Kunjungan'    => $text($data['EncounterCode']),
    'ID Encounter'      => $text($data['encounterIhs']),
    'Tanggal Kunjungan' => procedureResumeEscape(procedureResumeFormatDate($data['registrationDatetime'])),
    'Tujuan Kunjungan'  => procedureResumeEscape(procedureResumeDestinationLabel($data['destination'])),
    'Status Kunjungan'  => $text($data['encounterStatus']),
]);

procedureResumeRenderSection('Informasi Tindakan');
procedureResumeRenderRows([
    'Kategori'                => $text($data['procedureCategoryName']) . ' <small class="text-muted">(' . procedureResumeCodeText($data['procedureCategoryCode'], $data['procedureCategoryDipsplay']) . ')</small>',
    'Tindakan'                => '<b>' . $text($data['procedureName']) . '</b>'
        . ((int) ($data['referenceStatus'] ?? 1) !== 1 ? ' <span class="badge text-bg-danger">Referensi tidak aktif</span>' : ''),
    'Kode Tindakan (SNOMED)'  => procedureResumeCodeText($data['procedureCode'], $data['procedureDisplay']),
    'ICD-9 CM'                => procedureResumeCodeText($data['icd9Code'], $data['icd9Description']),
    'Lokasi Tubuh'            => $text($data['bodySiteName']) . ' <small class="text-muted">(' . procedureResumeCodeText($data['bodySiteCode'], $data['bodySiteDisplay']) . ')</small>',
    'Mulai'                   => procedureResumeEscape(procedureResumeFormatDate($data['procedureStart'])),
    'Selesai'                 => procedureResumeEscape(procedureResumeFormatDate($data['procedureEnd'])),
    'Alasan'                  => trim((string) ($data['resonCode'] ?? '')) !== ''
        ? procedureResumeEscape($data['resonReference'] . ' – ' . $data['resonCode'] . ' ' . $data['resonDisplay'])
        : '-',
    'Kondisi Setelah Tindakan' => nl2br($text($data['postProcedure'])),
]);

procedureResumeRenderSection('Performer');
if ($performers === null) {
    echo '<div class="alert alert-danger mb-0"><small>Gagal memuat daftar performer.</small></div>';
} elseif (!$performers) {
    echo '<p class="text-muted small mb-0">Belum ada performer.</p>';
} else {
    echo '<div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead class="table-light"><tr>'
        . '<th scope="col">Tipe</th><th scope="col">Nama</th><th scope="col">NIK</th><th scope="col">ID Practitioner</th><th scope="col">Catatan</th>'
        . '</tr></thead><tbody>';
    foreach ($performers as $performer) {
        $name = $text($performer['performerName']);
        if (empty($performer['medicalPersonelId'])) {
            $name .= ' <small class="text-muted">(data tenaga medis sudah dihapus)</small>';
        } elseif ((int) ($performer['personelStatus'] ?? 1) === 0) {
            $name .= ' <span class="badge text-bg-danger">Dihapus</span>';
        }
        echo '<tr>'
            . '<td><span class="badge text-bg-' . ($performer['performerType'] === 'Primary' ? 'primary' : 'secondary') . '">' . procedureResumeEscape(procedureResumeLabel(procedureResumePerformerTypes(), $performer['performerType'])) . '</span></td>'
            . '<td>' . $name . '</td>'
            . '<td>' . $text($performer['performerNik']) . '</td>'
            . '<td>' . $text($performer['id_practitioner']) . '</td>'
            . '<td>' . nl2br($text($performer['performerNote'])) . '</td>'
            . '</tr>';
    }
    echo '</tbody></table></div>';
}

procedureResumeRenderSection('Status');
procedureResumeRenderRows([
    'Status Tindakan' => procedureResumeStatusBadge($data),
    'ID Procedure'    => trim((string) ($data['satusehatCode'] ?? '')) !== ''
        ? '<span class="text-success">' . procedureResumeEscape($data['satusehatCode']) . '</span>'
        : '-',
]);

procedureResumeRenderSection('Metadata');
procedureResumeRenderRows([
    'Dibuat' => procedureResumeEscape(procedureResumeFormatDate($data['createAt']) . ' oleh ' . procedureResumeFormatUser($data['createByName'], $data['createBy'])),
    'Diubah' => procedureResumeEscape(procedureResumeFormatDate($data['updateAt']) . ' oleh ' . procedureResumeFormatUser($data['updateByName'], $data['updateBy'])),
]);
exit;
