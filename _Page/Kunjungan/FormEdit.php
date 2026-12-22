<?php
/**
 * FormEdit.php
 * Isi form edit kunjungan, memakai template FormKunjungan.php yang terisi sesuai record database.
 */

require_once __DIR__ . '/Common.php';

$data = encounterLoadForFragment('Update Encounter');
?>
<input type="hidden" name="csrf_token" value="<?= patientEscape(encounterCsrfToken()) ?>">
<input type="hidden" name="encounterId" value="<?= (int)$data['encounterId'] ?>">
<?php
    $formData = $data;
    $formSuffix = '_edit';
    $formCanCreatePatient = false;
    include __DIR__ . '/FormKunjungan.php';
?>
