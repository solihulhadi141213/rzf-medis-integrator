<?php
/**
 * FormFilter.php
 * Mengembalikan elemen input filter berdasarkan field yang dipilih.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!episodeHasAccess('List Episode Of Care Reference')) {
    echo '<input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Akses ditolak" readonly>';
    exit;
}

$field = (string)($_POST['keyword_by'] ?? '');

// ---------- Pilihan Input Berdasarkan Field ----------
if ($field === 'EpisodeOfCareReferenceCategory') {
    // Ambil daftar kategori yang tersedia untuk bahan filter.
    $categories = [];
    try {
        $stmt = $Conn->prepare(
            "SELECT DISTINCT EpisodeOfCareReferenceCategory AS category
             FROM episode_of_care_reference
             WHERE EpisodeOfCareReferenceCategory <> ''
             ORDER BY EpisodeOfCareReferenceCategory ASC
             LIMIT 500"
        );
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $exception) {
        error_log('[Episode filter category] ' . $exception->getMessage());
    }
    ?>
    <select name="keyword" id="keyword_form" class="form-select">
        <option value="">Semua kategori</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= episodeEscape($category) ?>"><?= episodeEscape($category) ?></option>
        <?php endforeach; ?>
    </select>
    <?php
} else {
    ?>
    <input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Masukkan kata kunci...">
    <?php
}
