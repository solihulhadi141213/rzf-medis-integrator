<?php
/**
 * ProsesCreatGeneralConsentResume.php
 * Membuat dokumen General Consent untuk satu kunjungan (status otomatis 1, metode Digital, ID Consent kosong).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Creat General Consent Resume')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
consentRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
$encounterId = consentPostId('encounterId');
$officerName = consentInput('petugas_edukasi_nama');
$officerNik  = consentInput('petugas_edukasi_nik');
$signerType  = consentInput('penandatangan_tipe');
$signerName  = consentInput('penandatangan_nama');
$signerNik   = consentInput('penandatangan_nik');
$policyRule  = consentInput('policy_rule');
$statements  = $_POST['pernyataan_pasien'] ?? [];

$error = null;
if ($encounterId < 1) {
    $error = 'The visit ID is invalid.';
} elseif ($officerName === '' || mb_strlen($officerName, 'UTF-8') > 255) {
    $error = 'Officer name is required and must not exceed 255 characters.';
} elseif ($officerNik !== '' && !preg_match('/^[0-9]{16}$/', $officerNik)) {
    $error = 'Officer NIK must contain exactly 16 digits.';
} elseif (!in_array($signerType, consentSignerTypes(), true)) {
    $error = 'Signer type must be Pasien, Keluarga, or Penanggung Jawab.';
} elseif ($signerName === '' || mb_strlen($signerName, 'UTF-8') > 255) {
    $error = 'Signer name is required and must not exceed 255 characters.';
} elseif ($signerNik !== '' && !preg_match('/^[0-9]{16}$/', $signerNik)) {
    $error = 'Signer NIK must contain exactly 16 digits.';
} elseif (!isset(consentPolicyRules()[$policyRule])) {
    $error = 'Policy rule must be opt-in or opt-out.';
} else {
    // Seluruh butir pernyataan wajib dicentang; teks disimpan dari server, bukan dari klien
    $checked = is_array($statements) ? array_map('strval', $statements) : [];
    $required = array_map('strval', array_keys(consentStatements()));
    sort($checked);
    if (array_values(array_unique($checked)) !== $required) {
        $error = 'All patient statements must be agreed.';
    }
}
if ($error !== null) {
    patientJson(['status' => 'error', 'message' => $error], 422);
}

// ---------- Proses Database ----------
$accountId = (int) ($SessionIdAkses ?? 0);
try {
    $Conn->beginTransaction();

    // Kunci kunjungan agar dua petugas tidak membuat dokumen ganda bersamaan
    $encounter = $Conn->prepare('SELECT encounterId, patientId FROM encounter WHERE encounterId = :id FOR UPDATE');
    $encounter->execute([':id' => $encounterId]);
    $encounterRow = $encounter->fetch(PDO::FETCH_ASSOC);
    if (!$encounterRow) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'The visit was not found.'], 404);
    }
    $exists = $Conn->prepare('SELECT 1 FROM general_consent WHERE encounterId = :id LIMIT 1');
    $exists->execute([':id' => $encounterId]);
    if ($exists->fetchColumn()) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'This visit already has a General Consent document.'], 409);
    }

    $Conn->prepare(
        'INSERT INTO general_consent
            (id_consent, encounterId, patientId, metode_consent, petugas_edukasi_id, petugas_edukasi_nama, petugas_edukasi_nik,
             penandatangan_tipe, penandatangan_nama, penandatangan_nik, policy_rule, pernyataan_pasien, status, datetime_create)
         VALUES
            (:id_consent, :encounterId, :patientId, :metode, :officerId, :officerName, :officerNik,
             :signerType, :signerName, :signerNik, :policyRule, :statements, 1, :createdAt)'
    )->execute([
        ':id_consent'  => '',
        ':encounterId' => $encounterId,
        ':patientId'   => (int) $encounterRow['patientId'],
        ':metode'      => consentMethod(),
        ':officerId'   => $accountId > 0 ? $accountId : null,
        ':officerName' => $officerName,
        ':officerNik'  => $officerNik !== '' ? $officerNik : null,
        ':signerType'  => $signerType,
        ':signerName'  => $signerName,
        ':signerNik'   => $signerNik !== '' ? $signerNik : null,
        ':policyRule'  => $policyRule,
        ':statements'  => json_encode(consentStatements(), JSON_UNESCAPED_UNICODE),
        ':createdAt'   => gmdate('Y-m-d H:i:s'),
    ]);
    $id = (int) $Conn->lastInsertId();
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Creat General Consent Resume');
    patientJson(['status' => 'success', 'message' => 'General Consent document created. Complete the signatures.', 'id' => $id]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[General Consent create] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'The General Consent document could not be saved.'], 500);
}
