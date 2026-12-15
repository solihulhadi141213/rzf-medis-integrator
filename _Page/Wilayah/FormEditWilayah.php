<?php
/** FormEditWilayah.php - Fragmen formulir ubah data wilayah. */
require_once __DIR__ . '/Common.php';
$level = (string) ($_GET['level'] ?? '');
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
$levels = wilayahLevels();
if (!isset($levels[$level]) || $id === false || $id < 1) { http_response_code(400); exit; }
$meta = $levels[$level];
wilayahRequireAccess('Update ' . $meta['permission']);
$record = wilayahGetRecord($level, (int) $id);
if (!$record) { http_response_code(404); exit; }
?>
<form id="ProsesEditWilayah" action="javascript:void(0);" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= wilayahEscape(wilayahCsrfToken()) ?>"><input type="hidden" name="level" value="<?= wilayahEscape($level) ?>"><input type="hidden" name="id" value="<?= (int) $id ?>">
    <?php foreach (wilayahGetAncestors($level, $record) as $ancestor): ?><div class="small text-muted mb-1"><?= wilayahEscape($ancestor['label']) ?>: <?= wilayahEscape($ancestor['name']) ?> (<?= wilayahEscape($ancestor['bps']) ?>)</div><?php endforeach; ?>
    <div class="mb-3 mt-3"><label class="form-label" for="wilayah_edit_name">Nama <?= wilayahEscape($meta['label']) ?> <span class="text-danger">*</span></label><input type="text" class="form-control" id="wilayah_edit_name" name="name" maxlength="<?= $meta['name_limit'] ?>" value="<?= wilayahEscape($record['name']) ?>" required></div>
    <div class="mb-3"><label class="form-label" for="wilayah_edit_bps">Kode BPS <span class="text-danger">*</span></label><input type="text" class="form-control" id="wilayah_edit_bps" name="bps" maxlength="<?= $meta['bps_limit'] ?>" value="<?= wilayahEscape($record['bps']) ?>" required></div>
    <div class="alert d-none" id="NotifikasiEditWilayah" role="alert"></div>
</form>
