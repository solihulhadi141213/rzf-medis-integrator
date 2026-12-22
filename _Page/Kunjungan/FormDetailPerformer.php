<?php
/**
 * FormDetailPerformer.php
 * Isi modal detail performer: peran dan data tenaga kesehatan yang terlibat pada kunjungan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Detail Encounter')) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Access denied.</div>');
}

// ---------- Ambil Data ----------
$encounterId = filter_var($_POST['encounterId'] ?? '', FILTER_VALIDATE_INT);
$performerId = filter_var($_POST['encounterPerformerId'] ?? '', FILTER_VALIDATE_INT);
try {
    $stmt = $Conn->prepare(
        'SELECT ep.performerType, ep.updateAt, a.name AS updateName,
                mp.medicalPersonelCode, mp.id_practitioner, mp.medicalPersonelCategory,
                mp.name, mp.gender, mp.email, mp.phone
         FROM encounter_performer AS ep
         INNER JOIN medical_personel AS mp ON mp.medicalPersonelId = ep.medicalPersonelId
         LEFT JOIN account AS a ON a.accountId = ep.updateBy
         WHERE ep.encounterPerformerId = :id AND ep.encounterId = :encounterId
         LIMIT 1'
    );
    $stmt->execute([
        ':id'          => $performerId && $performerId > 0 ? (int)$performerId : 0,
        ':encounterId' => $encounterId && $encounterId > 0 ? (int)$encounterId : 0,
    ]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Encounter performer detail] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger">Unable to load the performer.</div>');
}
if (!$data) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Performer was not found.</div>');
}

$sections = [
    'Peran' => [
        'Peran'      => encounterPerformerTypes()[$data['performerType']] ?? $data['performerType'],
        'Kode Peran' => $data['performerType'],
    ],
    'Tenaga Kesehatan' => [
        'Nama'            => $data['name'],
        'Kategori'        => $data['medicalPersonelCategory'],
        'Kode'            => $data['medicalPersonelCode'],
        'ID Practitioner' => $data['id_practitioner'],
        'Gender'          => patientGenderLabel($data['gender']),
        'Email'           => $data['email'],
        'Kontak'          => $data['phone'],
    ],
    'Metadata' => [
        'Diperbaharui Oleh' => $data['updateName'] ?? '-',
        'Diperbaharui Pada' => patientFormatDateTime($data['updateAt']),
    ],
];
encounterRenderSections($sections);
