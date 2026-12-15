<?php
/** FormTambahWilayah.php - Fragmen formulir tambah wilayah. */
require_once __DIR__ . '/Common.php';
$level = (string) ($_GET['level'] ?? 'province');
$levels = wilayahLevels();
if (!isset($levels[$level])) { http_response_code(400); exit; }
$meta = $levels[$level];
wilayahRequireAccess('Create ' . $meta['permission']);
$parentId = filter_var($_GET['parent_id'] ?? 0, FILTER_VALIDATE_INT);
$parentId = $parentId !== false && $parentId > 0 ? $parentId : 0;
$record = null;
if ($meta['parent'] !== null) {
    $parentLevel = ['city' => 'province', 'district' => 'city', 'village' => 'district'][$level];
    $record = wilayahGetRecord($parentLevel, $parentId);
    if (!$record) { http_response_code(400); exit; }
}
?>
<form id="ProsesTambahWilayah" action="javascript:void(0);" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= wilayahEscape(wilayahCsrfToken()) ?>">
    <input type="hidden" name="level" value="<?= wilayahEscape($level) ?>">
    <input type="hidden" name="parent_id" value="<?= $parentId ?>">
    <?php if ($record): ?>
        <div class="alert alert-light border mb-3">
            <strong>Wilayah induk:</strong>
            <?php
            $ancestorLabels = [];
            if ($level === 'city') {
                $ancestorLabels[] = 'Provinsi: ' . $record['name'] . (!empty($record['bps']) ? ' (' . $record['bps'] . ')' : '');
            } elseif ($level === 'district') {
                $ancestorLabels[] = 'Provinsi: ' . ($record['province_name'] ?? '') . (!empty($record['province_bps']) ? ' (' . $record['province_bps'] . ')' : '');
                $ancestorLabels[] = 'Kabupaten/Kota: ' . $record['name'] . (!empty($record['bps']) ? ' (' . $record['bps'] . ')' : '');
            } elseif ($level === 'village') {
                $ancestorLabels[] = 'Provinsi: ' . ($record['province_name'] ?? '') . (!empty($record['province_bps']) ? ' (' . $record['province_bps'] . ')' : '');
                $ancestorLabels[] = 'Kabupaten/Kota: ' . ($record['city_name'] ?? '') . (!empty($record['city_bps']) ? ' (' . $record['city_bps'] . ')' : '');
                $ancestorLabels[] = 'Kecamatan: ' . $record['name'] . (!empty($record['bps']) ? ' (' . $record['bps'] . ')' : '');
            }
            ?>
            <div><?= wilayahEscape(implode(' · ', $ancestorLabels)) ?></div>
        </div>
    <?php endif; ?>
    <div class="mb-3"><label class="form-label" for="wilayah_add_name">Nama <?= wilayahEscape($meta['label']) ?> <span class="text-danger">*</span></label><input type="text" class="form-control" id="wilayah_add_name" name="name" maxlength="<?= $meta['name_limit'] ?>" required></div>
    <div class="mb-3"><label class="form-label" for="wilayah_add_bps">Kode BPS <span class="text-danger">*</span></label><input type="text" class="form-control" id="wilayah_add_bps" name="bps" maxlength="<?= $meta['bps_limit'] ?>" required></div>
    <div class="alert d-none" id="NotifikasiTambahWilayah" role="alert"></div>
</form>
