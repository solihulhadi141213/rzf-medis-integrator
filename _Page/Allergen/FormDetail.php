<?php
    /**
     * FormDetail.php
     * Menampilkan detail lengkap data referensi alergen berdasarkan ID.
     * Waktu (createAt / updateAt) ditampilkan dalam zona waktu pengguna.
     */

    require_once __DIR__ . '/Common.php';

    // ---------- Akses dan Validasi ----------
    if (!allergenHasAccess('List Allergen')) {
        echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }

    $id = filter_var($_POST['id_alergi_alergen'] ?? '', FILTER_VALIDATE_INT);
    $data = $id ? allergenGetRecord((int)$id) : null;

    if (!$data) {
        echo '<div class="alert alert-danger">Data alergen tidak ditemukan.</div>';
        exit;
    }

    // ---------- Zona Waktu Pengguna ----------
    $userTimezoneName = $_SESSION['SessionUserTimezone'] ?? 'UTC';
    try {
        $userTimezone = new DateTimeZone($userTimezoneName);
    } catch (Throwable) {
        $userTimezone = new DateTimeZone('UTC');
    }

    // ---------- Label dan Pemetaan Kategori ----------
    $labels = [
        'allergenCategory' => 'Kategori',
        'allergenName'     => 'Nama alergen',
        'allergenCode'     => 'Code',
        'allergenDisplay'  => 'Display',
        'allergenSystem'   => 'System',
        'createAt'         => 'Dibuat',
        'updateAt'         => 'Diperbarui',
    ];

    $categoryLabels = [
        'Food'      => 'Makanan',
        'Medication' => 'Obat',
        'Environment' => 'Lingkungan',
        'Biologic'  => 'Biologis',
    ];

    // ---------- Fungsi Format Waktu ke Zona Waktu Pengguna ----------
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

<!-- Detail Data Alergen -->
<?php foreach ($labels as $field => $label): ?>
    <?php
    $value = $data[$field] ?? '';
    if ($field === 'allergenCategory') {
        $value = $categoryLabels[$value] ?? $value;
    } elseif (in_array($field, ['createAt', 'updateAt'], true)) {
        $value = $formatDate($value);
    }
    ?>
    <div class="row mb-2">
        <div class="col-sm-3 text-muted"><?= allergenEscape($label) ?></div>
        <div class="col-sm-9"><?= nl2br(allergenEscape($value ?: '-')) ?></div>
    </div>
<?php endforeach; ?>
