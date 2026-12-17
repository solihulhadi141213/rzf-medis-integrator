<?php
/**
 * FormDetail.php
 * Menampilkan detail lengkap data referensi denominator beserta metadata waktu dan pengguna.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!denominatorHasAccess('List Medication Denominator')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['medicationDenominatorId'] ?? '', FILTER_VALIDATE_INT);
$data = null;

if ($id && $id > 0) {
    try {
        $stmt = $Conn->prepare(
            'SELECT d.*, creator.name AS CreateByName, updater.name AS UpdateByName
             FROM medication_denominator d
             LEFT JOIN account creator ON d.CreateBy = creator.accountId
             LEFT JOIN account updater ON d.UpdateBy = updater.accountId
             WHERE d.medicationDenominatorId = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => (int) $id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $exception) {
        error_log('[Denominator detail] ' . $exception->getMessage());
        $data = null;
    }
}

if (!$data) {
    echo '<div class="alert alert-danger">Data referensi denominator tidak ditemukan.</div>';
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
    'medicationDenominatorName'    => 'Nama Denominator',
    'medicationDenominatorDisplay' => 'Display',
    'medicationDenominatorCode'    => 'Code',
    'medicationDenominatorSystem'  => 'Sistem Referensi',
    'CreateAt'                     => 'Dibuat Pada',
    'CreateByName'                 => 'Dibuat Oleh',
    'UpdateAt'                     => 'Diperbarui Pada',
    'UpdateByName'                 => 'Diperbarui Oleh',
];
?>
<!-- Detail Data Denominator -->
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
        <div class="col-sm-4 text-muted"><?= denominatorEscape($label) ?></div>
        <div class="col-sm-8"><?= nl2br(denominatorEscape($value)) ?></div>
    </div>
<?php endforeach; ?>
<?php exit; ?>
