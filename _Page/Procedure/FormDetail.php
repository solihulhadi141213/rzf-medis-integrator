<?php
    require_once __DIR__ . '/Common.php';

    if (!procedureHasAccess('List Procedure Reference')) {
        echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }

    $id = filter_var($_POST['procedureReferenceId'] ?? '', FILTER_VALIDATE_INT);
    $data = $id ? procedureGetRecord((int)$id) : null;

    if (!$data) {
        echo '<div class="alert alert-danger">Data referensi tindakan tidak ditemukan.</div>';
        exit;
    }

    $userTimezoneName = $_SESSION['SessionUserTimezone'] ?? 'UTC';
    try {
        $userTimezone = new DateTimeZone($userTimezoneName);
    } catch (Throwable) {
        $userTimezone = new DateTimeZone('UTC');
    }

    $labels = [
        'procedureCategoryName'  => 'Kategori Tindakan',
        'procedureCategoryCode'  => 'Kode Kategori',
        'procedureCategoryDipsplay' => 'Display Kategori',
        'procedureCategorySystem' => 'Sistem Referensi Kategori',
        'procedureName'          => 'Nama Tindakan',
        'procedureCode'          => 'Kode Tindakan',
        'procedureDisplay'       => 'Display Tindakan',
        'procedureSystem'        => 'Sistem Referensi Tindakan',
        'bodySiteName'           => 'Nama Body Site',
        'bodySiteCode'           => 'Kode Body Site',
        'bodySiteDisplay'        => 'Display Body Site',
        'bodySiteSystem'         => 'Sistem Referensi Body Site',
        'icd9Code'               => 'Kode ICD9',
        'icd9Description'        => 'Deskripsi ICD9',
        'status'                 => 'Status',
        'createAt'               => 'Dibuat',
        'updateAt'               => 'Diperbarui',
    ];

    $formatDate = static function ($value) use ($userTimezone): string {
        if (empty($value)) {
            return '-';
        }
        try {
            $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
            return $date ? $date->setTimezone($userTimezone)->format('d/m/Y H:i T') : '-';
        } catch (Throwable) {
            return '-';
        }
    };
?>
<!-- Detail Data Referensi Tindakan -->
<?php foreach ($labels as $field => $label): ?>
    <?php
    $value = $data[$field] ?? '';
    if (in_array($field, ['createAt', 'updateAt'], true)) {
        $value = $formatDate($value);
    }
    if ($field === 'status') {
        $value = $value === 1 ? 'Active' : 'Inactive';
    }
    ?>
    <div class="row mb-2">
        <div class="col-sm-3 text-muted"><?= procedureEscape($label) ?></div>
        <div class="col-sm-9"><?= nl2br(procedureEscape($value ?: '-')) ?></div>
    </div>
<?php endforeach; ?>