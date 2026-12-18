<?php
/**
 * Select2Banks.php
 * Mengembalikan nama bank yang sudah digunakan oleh supplier.
 */

require_once __DIR__ . '/Common.php';

if (!supplierHasAccess('List Supplier')) {
    http_response_code(403);
    supplierJson(['results' => [], 'message' => 'Akses ditolak.']);
}

$search = trim((string)($_GET['q'] ?? ''));

try {
    $sql = 'SELECT DISTINCT TRIM(bank_name) AS bank_name
            FROM supplier
            WHERE bank_name IS NOT NULL AND TRIM(bank_name) <> \'\'';
    $parameters = [];

    if ($search !== '') {
        $sql .= ' AND LOWER(TRIM(bank_name)) LIKE :search';
        $parameters[':search'] = '%' . mb_strtolower($search, 'UTF-8') . '%';
    }

    $sql .= ' ORDER BY bank_name ASC';
    $statement = $Conn->prepare($sql);
    $statement->execute($parameters);

    $results = [];
    foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $bankName) {
        $bankName = trim((string)$bankName);
        if ($bankName !== '') {
            $results[] = ['id' => $bankName, 'text' => $bankName];
        }
    }

    supplierJson(['results' => $results]);
} catch (Throwable $exception) {
    error_log('[Supplier select2 banks] ' . $exception->getMessage());
    http_response_code(500);
    supplierJson(['results' => [], 'message' => 'Gagal memuat daftar bank.']);
}
