<?php
/**
 * FormDetail.php
 * Menampilkan detail data Poliklinik beserta metadata pembuatan dan pembaruan.
 */

require_once __DIR__ . '/Common.php';

if (!polyclinicHasAccess('List Polyclinic')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['id_polyclinic'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? polyclinicGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data poliklinik tidak ditemukan.</div>';
    exit;
}

// ---------- Zona Waktu Pengguna ----------
$userTimezoneName = $_SESSION['SessionUserTimezone'] ?? 'UTC';
try {
    $userTimezone = new DateTimeZone($userTimezoneName);
} catch (Throwable) {
    $userTimezone = new DateTimeZone('UTC');
}

// Konversi waktu UTC dari database ke zona waktu pengguna (dd/mm/YYYY H:i T)
$formatDate = static function ($value) use ($userTimezone): string {
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string)$value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone($userTimezone)->format('d/m/Y H:i T') : '-';
};
?>

<!-- Detail Data Poliklinik -->
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Kode Poliklinik</div>
    <div class="col-sm-9"><?= nl2br(polyclinicEscape($data['polyclinicCode'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Nama Poliklinik</div>
    <div class="col-sm-9"><?= nl2br(polyclinicEscape($data['polyclinicName'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">ID Location</div>
    <div class="col-sm-9"><?= nl2br(polyclinicEscape($data['satuSehatCode'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Status</div>
    <div class="col-sm-9"><?= (int)$data['polyclinicStatus'] === 1 ? 'Active' : 'Inactive' ?></div>
</div>

<!-- Metadata -->
<hr>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Dibuat Pada</div>
    <div class="col-sm-9"><?= polyclinicEscape($formatDate($data['createdDate'])) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Dibuat Oleh</div>
    <div class="col-sm-9"><?= polyclinicEscape($data['createdByName'] ?: '-') ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Update Pada</div>
    <div class="col-sm-9"><?= empty($data['updatedDate']) ? '-' : polyclinicEscape($formatDate($data['updatedDate'])) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Update Oleh</div>
    <div class="col-sm-9"><?= empty($data['updatedDate']) ? '-' : polyclinicEscape($data['updatedByName'] ?: '-') ?></div>
</div>
