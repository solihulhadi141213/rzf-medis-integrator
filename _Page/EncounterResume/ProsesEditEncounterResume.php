<?php
/**
 * ProsesEditEncounterResume.php
 * Memperbarui resource Encounter SATUSEHAT untuk kunjungan yang sudah memiliki ID Encounter (PUT).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Update Encounter Resume')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
encounterResumeRequireCsrf();

// ---------- Proses ----------
encounterResumeProcessSend(true);
