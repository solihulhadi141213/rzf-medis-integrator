<?php
    /**
     * FormDetail.php
     * Menampilkan detail lengkap data referensi body site berdasarkan ID.
     * Waktu (datetime_create / datetime_update) ditampilkan dalam zona waktu pengguna.
     */

    require_once __DIR__ . '/Common.php';

    // ---------- Akses dan Validasi ----------
    if (!bodySiteHasAccess('List Body Site')) {
        echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }

    $id = filter_var($_POST['id_body_site'] ?? '', FILTER_VALIDATE_INT);
    $data = $id ? bodySiteGetRecord((int)$id) : null;

    if (!$data) {
        echo '<div class="alert alert-danger">Data body site tidak ditemukan.</div>';
        exit;
    }

    // ---------- Zona Waktu Pengguna ----------
    $userTimezoneName = $_SESSION['SessionUserTimezone'] ?? 'UTC';
    try {
        $userTimezone = new DateTimeZone($userTimezoneName);
    } catch (Throwable) {
        $userTimezone = new DateTimeZone('UTC');
    }

    // ---------- Label dan Pemetaan ----------
    $labels = [
        'body_site_name'     => 'Nama Body Site',
        'body_site_display'  => 'Nama Tampilan',
        'body_site_code'     => 'Kode Body Site',
        'body_site_system'   => 'Sistem Sumber',
        'datetime_create'    => 'Dibuat',
        'datetime_update'    => 'Diperbarui',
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

<!-- Detail Data Body Site -->
<?php foreach ($labels as $field => $label): ?>
    <?php
    $value = $data[$field] ?? '';
    if (in_array($field, ['datetime_create', 'datetime_update'], true)) {
        $value = $formatDate($value);
    }
    ?>
    <div class="row mb-2">
        <div class="col-sm-3 text-muted"><?= bodySiteEscape($label) ?></div>
        <div class="col-sm-9"><?= nl2br(bodySiteEscape($value ?: '-')) ?></div>
    </div>
<?php endforeach; ?>
