<?php
/**
 * ProsesSendEncounterResume.php
 * Mengirim kunjungan yang belum memiliki ID Encounter ke resource Encounter SATUSEHAT (POST).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Send Encounter Resume')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
encounterResumeRequireCsrf();

// ---------- Proses ----------
encounterResumeProcessSend(false);
