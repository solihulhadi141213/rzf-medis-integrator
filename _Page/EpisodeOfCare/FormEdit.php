<?php
/**
 * FormEdit.php
 * Menampilkan form edit referensi episode perawatan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!episodeHasAccess('Update Episode Of Care Reference')) {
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

// ---------- Form Edit ----------
?>
<input type="hidden" name="id_episode_of_care_reference" value="<?= (int)$data['EpisodeOfCareReferenceId'] ?>">

<div class="row mb-3">
    <div class="col-12" id="kategoriEpisodeSelect2_edit">
        <label for="kategori_episode_edit" class="form-label">Kategori Episode Perawatan <span class="text-danger">*</span></label>
        <select name="kategori_episode" id="kategori_episode_edit" class="form-select" required>
            <option value="<?= episodeEscape($data['EpisodeOfCareReferenceCategory']) ?>" selected><?= episodeEscape($data['EpisodeOfCareReferenceCategory']) ?></option>
        </select>
    </div>
</div>
<div class="row mb-3">
    <div class="col-12">
        <label for="nama_episode_edit" class="form-label">Nama Episode Perawatan <span class="text-danger">*</span></label>
        <input type="text" name="nama_episode" id="nama_episode_edit" class="form-control" maxlength="255" required value="<?= episodeEscape($data['EpisodeOfCareReferenceName']) ?>">
    </div>
</div>
<div class="row mb-3">
    <div class="col-12">
        <label for="display_episode_edit" class="form-label">Display Episode Perawatan <span class="text-danger">*</span></label>
        <input type="text" name="display_episode" id="display_episode_edit" class="form-control" maxlength="255" required value="<?= episodeEscape($data['EpisodeOfCareReferenceDisplay']) ?>">
    </div>
</div>
<div class="row mb-3">
    <div class="col-12">
        <label for="kode_episode_edit" class="form-label">Kode Episode Perawatan <span class="text-danger">*</span></label>
        <input type="text" name="kode_episode" id="kode_episode_edit" class="form-control" maxlength="255" required value="<?= episodeEscape($data['EpisodeOfCareReferenceCode']) ?>">
    </div>
</div>
<div class="row mb-3">
    <div class="col-12">
        <label for="sistem_episode_edit" class="form-label">Sistem Referensi <span class="text-danger">*</span></label>
        <input type="url" name="sistem_episode" id="sistem_episode_edit" class="form-control" maxlength="255" required value="<?= episodeEscape($data['EpisodeOfCareReferenceSystem']) ?>">
        <small class="form-text text-muted">Masukkan URL sistem referensi yang valid.</small>
    </div>
</div>
