<?php
/**
 * FormDetail.php
 * Menampilkan detail lengkap data permintaan akses pengguna beserta metadata waktu.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!accountRequestHasAccess('List Account')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['id_account_request'] ?? '', FILTER_VALIDATE_INT);
$data = ($id && $id > 0) ? accountRequestGetRecord((int) $id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data permintaan akses tidak ditemukan.</div>';
    exit;
}

$labels = [
    'nik'        => 'NIK',
    'nama'       => 'Nama Lengkap',
    'kontak'     => 'Kontak',
    'email'      => 'Email',
    'deskripsi'  => 'Deskripsi / Tujuan',
    'status'     => 'Status',
    'keterangan' => 'Keterangan',
    'create_at'  => 'Dibuat Pada',
    'update_at'  => 'Diperbarui Pada',
];
?>
<!-- Detail Data Permintaan Akses -->
<?php foreach ($labels as $field => $label): ?>
    <?php
    if (in_array($field, ['create_at', 'update_at'], true)) {
        $value = accountRequestFormatDate($data[$field] ?? null);
    } else {
        $value = ($data[$field] ?? '') !== '' ? $data[$field] : '-';
    }
    ?>
    <div class="row mb-2">
        <div class="col-sm-4 text-muted"><?= accountRequestEscape($label) ?></div>
        <div class="col-sm-8"><?= nl2br(accountRequestEscape($value)) ?></div>
    </div>
<?php endforeach; ?>
<?php exit; ?>
