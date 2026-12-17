<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Medication Form.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

/**
 * Escape nilai string sebelum ditampilkan ke HTML.
 */
function medicationFormEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Memeriksa izin akses fitur berdasarkan sesi pengguna.
 */
function medicationFormHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

/**
 * Mengirimkan respons JSON dan menghentikan eksekusi script.
 */
function medicationFormJson(array $payload): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Membaca dan membersihkan input string dari $_POST.
 */
function medicationFormInput(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/**
 * Mengambil satu baris data medication_form_reference berdasarkan ID.
 */
function medicationFormGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT * FROM medication_form_reference WHERE medicationFormId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Mengembalikan daftar group sediaan yang diizinkan sesuai skema database.
 */
function medicationFormAllowedGroups(): array
{
    return ['Obat', 'Alkes'];
}
