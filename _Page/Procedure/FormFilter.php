<?php
    require_once __DIR__ . '/Common.php';
    $keywordBy = (string)($_POST['keyword_by'] ?? '');
    $options = [
        'procedureCategoryName' => 'Kategori',
        'procedureName' => 'Nama Tindakan',
        'bodySiteName' => 'Body Site',
        'icd9Description' => 'ICD9',
    ];
?>
<select name="keyword" id="keyword_form" class="form-control" placeholder="Masukkan kata kunci..."><?php if ($keywordBy !== '' && isset($options[$keywordBy])): ?><option value="" disabled selected><?= $options[$keywordBy] ?></option><?php else: ?><option value="" disabled selected>Pilih dasar pencarian terlebih dahulu</option><?php endif; ?></select>