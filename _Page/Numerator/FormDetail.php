<?php
/**
 * FormDetail.php
 * Menampilkan detail lengkap data referensi numerator beserta metadata waktu dan pengguna.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!numeratorHasAccess('List Medication Numerator')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['medicationNumeratorId'] ?? '', FILTER_VALIDATE_INT);
$data = null;

if ($id && $id > 0) {
    try {
        $stmt = $Conn->prepare(
            'SELECT n.*, creator.name AS CreateByName, updater.name AS UpdateByName
             FROM medication_numerator n
             LEFT JOIN account creator ON n.CreateBy = creator.accountId
             LEFT JOIN account updater ON n.UpdateBy = updater.accountId
             WHERE n.medicationNumeratorId = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => (int) $id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $exception) {
        error_log('[Numerator detail] ' . $exception->getMessage());
        $data = null;
    }
}

if (!$data) {
    echo '<div class="alert alert-danger">Data referensi numerator tidak ditemukan.</div>';
    exit;
}

// ---------- Zona Waktu Pengguna ----------
$userTimezoneName = $_SESSION['SessionUserTimezone'] ?? 'UTC';
try {
    $userTimezone = new DateTimeZone($userTimezoneName);
} catch (Throwable $exception) {
    $userTimezone = new DateTimeZone('UTC');
}

// ---------- Fungsi Format Waktu ke Zona Waktu Pengguna ----------
$formatDate = static function ($value) use ($userTimezone): string {
    if (empty($value)) {
        return '-';
    }
    try {
        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
        return $date ? $date->setTimezone($userTimezone)->format('d/m/Y H:i T') : '-';
    } catch (Throwable $exception) {
        return '-';
    }
};

// ---------- Format Informasi Pengguna ----------
$formatUser = static function ($name, $userId): string {
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    if (!empty($userId)) {
        return 'Account #' . (int) $userId;
    }
    return '-';
};

// ---------- Pemetaan Label ----------
$labels = [
    'medicationNumeratorName'   => 'Nama Numerator',
    'medicationNumeratorUnit'   => 'Unit',
    'medicationNumeratorCode'   => 'Code',
    'medicationNumeratorSystem' => 'System',
    'CreateAt'                  => 'Dibuat Pada',
    'CreateByName'              => 'Dibuat Oleh',
    'UpdateAt'                  => 'Diperbarui Pada',
    'UpdateByName'              => 'Diperbarui Oleh',
];
?>
<!-- Detail Data Numerator -->
<?php foreach ($labels as $field => $label): ?>
    <?php
    if (in_array($field, ['CreateAt', 'UpdateAt'], true)) {
        $value = $formatDate($data[$field] ?? null);
    } elseif ($field === 'CreateByName') {
        $value = $formatUser($data['CreateByName'] ?? null, $data['CreateBy'] ?? null);
    } elseif ($field === 'UpdateByName') {
        $value = $formatUser($data['UpdateByName'] ?? null, $data['UpdateBy'] ?? null);
    } else {
        $value = ($data[$field] ?? '') !== '' ? $data[$field] : '-';
    }
    ?>
    <div class="row mb-2">
        <div class="col-sm-4 text-muted"><?= numeratorEscape($label) ?></div>
        <div class="col-sm-8"><?= nl2br(numeratorEscape($value)) ?></div>
    </div>
<?php endforeach; ?>
<?php exit; ?>
