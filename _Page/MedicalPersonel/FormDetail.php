<?php
/**
 * FormDetail.php
 * Menampilkan detail tenaga medis beserta metadata.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('List Medical Personel')) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Access denied.</div>');
}

$id = filter_var($_POST['medicalPersonelId'] ?? '', FILTER_VALIDATE_INT);
try {
    $data = $id && $id > 0 ? medicalPersonelGetRecord((int)$id) : null;
} catch (Throwable $exception) {
    error_log('[MedicalPersonel detail] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger">Unable to load the medical personel record.</div>');
}
if (!$data) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Medical personel was not found.</div>');
}

$fields = [
    'Kode Tenaga Medis' => $data['medicalPersonelCode'],
    'Kategori Praktisi' => $data['medicalPersonelCategory'],
    'Nama Praktisi' => $data['name'],
    'NIK' => $data['nik'],
    'ID Practitioner' => $data['id_practitioner'],
    'Jenis Kelamin' => $data['gender'] === 'Male' ? 'Laki-laki' : 'Perempuan',
    'Alamat Email' => $data['email'],
    'No. Kontak' => $data['phone'],
    'Status Warga Negara' => $data['citizenshipStatus'],
    'Provinsi' => $data['provinceName'],
    'Kabupaten/Kota' => $data['cityName'],
    'Kecamatan' => $data['districtName'],
    'Desa/Kelurahan' => $data['villageName'],
    'Kode Pos' => $data['postalCode'],
    'Alamat Selengkapnya' => $data['address'],
    'Status' => (int)$data['status'] === 1 ? 'Aktif' : 'Tidak aktif',
    'Dibuat oleh' => $data['createdName'],
    'Tanggal dibuat' => medicalPersonelFormatDateTime($data['createdDate']),
    'Diubah oleh' => $data['updatedName'],
    'Tanggal diubah' => medicalPersonelFormatDateTime($data['updatedDate']),
];
?>
<div class="row g-3">
    <?php if (!empty($data['photo'])): ?>
        <div class="col-12 text-center">
            <img src="_Page/MedicalPersonel/Foto.php?id=<?= (int)$data['medicalPersonelId'] ?>" alt="Foto <?= medicalPersonelEscape($data['name']) ?>" class="img-thumbnail" style="max-width: 180px; max-height: 180px;">
        </div>
    <?php endif; ?>
    <?php foreach ($fields as $label => $value): ?>
        <div class="col-md-6">
            <div class="small text-muted"><?= medicalPersonelEscape($label) ?></div>
            <div class="text-break"><?= nl2br(medicalPersonelEscape($value ?: '-')) ?></div>
        </div>
    <?php endforeach; ?>
</div>
