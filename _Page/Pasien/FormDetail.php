<?php
/**
 * FormDetail.php
 * Menampilkan detail master pasien per segmen beserta metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('List Patient')) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Access denied.</div>');
}

// ---------- Ambil Data ----------
$id = filter_var($_POST['patientId'] ?? '', FILTER_VALIDATE_INT);
try {
    $data = $id && $id > 0 ? patientGetRecord((int)$id) : null;
} catch (Throwable $exception) {
    error_log('[Patient detail] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger">Unable to load the patient record.</div>');
}
if (!$data) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Patient was not found.</div>');
}

// ---------- Susun Segmen ----------
$rtRw = trim((string)($data['rt'] ?? '')) !== '' || trim((string)($data['rw'] ?? '')) !== ''
    ? ($data['rt'] ?: '-') . '/' . ($data['rw'] ?: '-')
    : '';
$motherText = (string)($data['motherMedicalRecord'] ?? '');
if ($motherText !== '' && !empty($data['motherName'])) {
    $motherText .= ' - ' . $data['motherName'];
}
$sections = [
    'Master Rekam Medis' => [
        'Kategori Pasien' => (int)$data['isInfant'] === 1 ? 'Bayi' : 'Bukan Bayi',
        'No.RM'           => $data['noMedicalRecord'],
        'No.RM Ibu'       => $motherText,
        'NIK'             => $data['nik'],
        'ID IHS'          => $data['satuSehatCode'],
    ],
    'Identitas Pasien' => [
        'Nama Lengkap'        => $data['name'],
        'Email'               => $data['email'],
        'No.Kontak'           => $data['phone'],
        'Gender'              => patientGenderLabel($data['gender']),
        'Tempat Lahir'        => $data['birthPlace'],
        'Tanggal Lahir'       => patientFormatDate($data['birthDate']) . ' (' . patientAge($data['birthDate']) . ')',
        'Agama'               => $data['religion'],
        'Status Pernikahan'   => patientMaritalStatuses()[(string)$data['martialStatus']] ?? '',
        'Pendidikan Terakhir' => $data['lastEducation'],
        'Pekerjaan'           => $data['occupation'],
        'Bahasa'              => $data['language'],
        'Etnis/Suku Bangsa'   => $data['ethnic'],
        'Status Warga Negara' => $data['citizenshipStatus'],
    ],
    'Alamat' => [
        'Provinsi'       => $data['provinceName'],
        'Kab/Kota'       => $data['cityName'],
        'Kecamatan'      => $data['districtName'],
        'Desa/Kelurahan' => $data['villageName'],
        'RT/RW'          => $rtRw,
        'Kode Pos'       => $data['postalCode'],
        'Alamat'         => $data['address'],
    ],
    'Status Rekam Medis' => [
        'Status'                 => $data['medicalRecordStatus'],
        'No.RM Lama'             => $data['oldMedicalRecord'],
        'No.Kartu Keluarga (KK)' => $data['kkNumber'],
        'Nama Kepala Keluarga'   => $data['kkName'],
    ],
];
$metadata = [
    'Dibuat Oleh'       => $data['createName'],
    'Dibuat Pada'       => patientFormatDateTime($data['createAt']),
    'Diperbaharui Oleh' => $data['updateName'],
    'Diperbaharui Pada' => patientFormatDateTime($data['updateAt']),
];
?>
<?php foreach ($sections as $sectionTitle => $fields): ?>
    <!-- <?= patientEscape($sectionTitle) ?> -->
    <h6 class="fw-bold mb-3"><?= patientEscape($sectionTitle) ?></h6>
    <?php foreach ($fields as $label => $value): ?>
        <div class="row mb-2">
            <div class="col-sm-4 text-muted"><?= patientEscape($label) ?></div>
            <div class="col-sm-8 text-break"><?= nl2br(patientEscape(($value ?? '') !== '' ? $value : '-')) ?></div>
        </div>
    <?php endforeach; ?>
    <hr>
<?php endforeach; ?>

<!-- Lampiran -->
<h6 class="fw-bold mb-3">Lampiran</h6>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Foto Pasien</div>
    <div class="col-sm-8">
        <?php if (!empty($data['photo'])): ?>
            <a href="_Page/Pasien/Foto.php?id=<?= (int)$data['patientId'] ?>" target="_blank" rel="noopener">Lihat Foto</a>
        <?php else: ?>
            -
        <?php endif; ?>
    </div>
</div>
<hr>

<!-- Metadata -->
<h6 class="fw-bold mb-3">Metadata</h6>
<?php foreach ($metadata as $label => $value): ?>
    <div class="row mb-2">
        <div class="col-sm-4 text-muted"><?= patientEscape($label) ?></div>
        <div class="col-sm-8 text-break"><?= patientEscape(($value ?? '') !== '' ? $value : '-') ?></div>
    </div>
<?php endforeach; ?>
