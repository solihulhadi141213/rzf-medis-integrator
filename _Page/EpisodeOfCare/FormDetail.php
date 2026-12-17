<?php
/**
 * FormDetail.php
 * Menampilkan detail data referensi episode perawatan untuk modal detail.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!episodeHasAccess('List Episode Of Care Reference')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

// ---------- Ambil Data ----------
$id   = filter_var($_POST['id_episode_of_care_reference'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? episodeGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data referensi episode perawatan tidak ditemukan.</div>';
    exit;
}

// ---------- Daftar Label Detail ----------
$labels = [
    'EpisodeOfCareReferenceId'       => 'ID Referensi',
    'EpisodeOfCareReferenceCategory' => 'Kategori Episode Perawatan',
    'EpisodeOfCareReferenceName'     => 'Nama Episode Perawatan',
    'EpisodeOfCareReferenceDisplay'  => 'Display Episode Perawatan',
    'EpisodeOfCareReferenceCode'     => 'Kode Episode Perawatan',
    'EpisodeOfCareReferenceSystem'   => 'Sistem Referensi',
    'CreateAt'                       => 'Dibuat',
    'UpdateAt'                       => 'Diperbarui',
];
?>
<?php foreach ($labels as $field => $label): ?>
    <?php
    $value = $data[$field] ?? '';
    if (in_array($field, ['CreateAt', 'UpdateAt'], true)) {
        $value = episodeFormatDateTime($value);
    }
    ?>
    <div class="row mb-2">
        <div class="col-4 text-muted"><?= episodeEscape($label) ?></div>
        <div class="col-8"><?= nl2br(episodeEscape($value !== '' && $value !== null ? $value : '-')) ?></div>
    </div>
<?php endforeach; ?>
