<?php
/**
 * FormHapus.php
 * Menampilkan formulir konfirmasi hapus referensi episode perawatan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!episodeHasAccess('Delete Episode Of Care Reference')) {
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

// ---------- Daftar Label Data ----------
$labels = [
    'EpisodeOfCareReferenceCategory' => 'Kategori Episode Perawatan',
    'EpisodeOfCareReferenceName'     => 'Nama Episode Perawatan',
    'EpisodeOfCareReferenceDisplay'  => 'Display Episode Perawatan',
    'EpisodeOfCareReferenceCode'     => 'Kode Episode Perawatan',
    'EpisodeOfCareReferenceSystem'   => 'Sistem Referensi',
];
?>
<input type="hidden" name="id_episode_of_care_reference" value="<?= (int)$data['EpisodeOfCareReferenceId'] ?>">

<?php foreach ($labels as $field => $label): ?>
    <div class="row mb-2">
        <div class="col-4 text-muted"><?= episodeEscape($label) ?></div>
        <div class="col-8"><?= nl2br(episodeEscape($data[$field] ?? '-')) ?></div>
    </div>
<?php endforeach; ?>

<div class="alert alert-warning mb-0">
    Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini
</div>
