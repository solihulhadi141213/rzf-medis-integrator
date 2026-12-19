<?php
/**
 * FormDetail.php
 * Menampilkan detail data Unit/Satuan berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

if (!unitHasAccess('List Unit Reference')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['id_unit'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? unitGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data unit/satuan tidak ditemukan.</div>';
    exit;
}

// ---------- Zona Waktu Pengguna ----------
$userTimezoneName = $_SESSION['SessionUserTimezone'] ?? 'UTC';
try {
    $userTimezone = new DateTimeZone($userTimezoneName);
} catch (Throwable) {
    $userTimezone = new DateTimeZone('UTC');
}

// Konversi waktu UTC dari database ke zona waktu pengguna
$formatDate = static function ($value) use ($userTimezone): string {
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string)$value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone($userTimezone)->format('d/m/Y H:i T') : '-';
};

$labels = [
    'unitName'    => 'Unit/Satuan',
    'unitDisplay' => 'Display',
    'unitCode'    => 'Kode',
    'unitSystem'  => 'System',
];
?>

<!-- Detail Data Unit/Satuan -->
<?php foreach ($labels as $field => $label): ?>
    <div class="row mb-2">
        <div class="col-sm-3 text-muted"><?= unitEscape($label) ?></div>
        <div class="col-sm-9"><?= nl2br(unitEscape($data[$field] ?: '-')) ?></div>
    </div>
<?php endforeach; ?>

<!-- Metadata Pembuatan dan Pembaruan -->
<hr>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Dibuat</div>
    <div class="col-sm-9"><?= unitEscape($formatDate($data['CreateAt'])) ?> oleh <?= unitEscape($data['createByName'] ?: '-') ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Diperbarui</div>
    <div class="col-sm-9"><?= empty($data['UpdateAt']) ? '-' : unitEscape($formatDate($data['UpdateAt'])) . ' oleh ' . unitEscape($data['updateByName'] ?: '-') ?></div>
</div>
