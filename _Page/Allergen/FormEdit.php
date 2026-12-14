<?php
/**
 * FormEdit.php
 * Menampilkan form edit referensi alergen berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!allergenHasAccess('Update Allergen')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id = filter_var($_POST['id_alergi_alergen'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? allergenGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data alergen tidak ditemukan.</div>';
    exit;
}

// ---------- Opsi Kategori ----------
$categories = [
    'Food'      => 'Makanan (Food)',
    'Medication' => 'Obat (Medication)',
    'Environment' => 'Lingkungan (Environment)',
    'Biologic'  => 'Biologis (Biologic)',
];
?>

<input type="hidden" name="id_alergi_alergen" value="<?= (int)$data['AllergenId'] ?>">

<!-- Field: Kategori -->
<div class="mb-3">
    <label class="form-label" for="kategori_alergen_edit">Kategori</label>
    <select name="kategori_alergen" id="kategori_alergen_edit" class="form-select" required>
        <option value="">Pilih kategori</option>
        <?php foreach ($categories as $value => $label): ?>
            <option value="<?= allergenEscape($value) ?>" <?= $data['allergenCategory'] === $value ? 'selected' : '' ?>>
                <?= allergenEscape($label) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<!-- Field: Nama alergen -->
<div class="mb-3">
    <label class="form-label" for="nama_alergen_edit">Nama alergen</label>
    <input
        name="nama_alergen"
        id="nama_alergen_edit"
        class="form-control"
        maxlength="255"
        required
        value="<?= allergenEscape($data['allergenName']) ?>"
    >
</div>

<!-- Field: Code -->
<div class="mb-3">
    <label class="form-label" for="code_alergen_edit">Code</label>
    <input
        name="code_alergen"
        id="code_alergen_edit"
        class="form-control"
        maxlength="20"
        value="<?= allergenEscape($data['allergenCode']) ?>"
    >
</div>

<!-- Field: Display -->
<div class="mb-3">
    <label class="form-label" for="display_alergen_edit">Display</label>
    <input
        name="display_alergen"
        id="display_alergen_edit"
        class="form-control"
        maxlength="255"
        value="<?= allergenEscape($data['allergenDisplay']) ?>"
    >
</div>

<!-- Field: System -->
<div class="mb-3">
    <label class="form-label" for="system_alergen_edit">System</label>
    <textarea
        name="system_alergen"
        id="system_alergen_edit"
        class="form-control"
        rows="2"
    ><?= allergenEscape($data['allergenSystem']) ?></textarea>
</div>
