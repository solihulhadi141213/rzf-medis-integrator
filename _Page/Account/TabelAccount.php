<?php
/**
 * TabelAccount.php
 * Memuat daftar akun, filter, paging, serta izin aksi pengguna.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
accountRequireAccess('List Account');
accountRequireCsrf();

// ---------- Ambil serta validasi filter ----------
$keyword = accountPost('keyword', 500);
$keywordBy = accountPost('keyword_by', 20);
$allowedSearch = ['all', 'name', 'email', 'phone'];
$allowedOrder = ['accountId', 'name', 'email'];
$orderBy = accountPost('order_by', 20);
$sortBy = strtoupper(accountPost('sort_by', 4));
$status = accountPost('status', 1);
$levelValue = accountPost('id_account_level', 12);
$limitValue = filter_var($_POST['limit'] ?? 10, FILTER_VALIDATE_INT);
$pageValue = filter_var($_POST['page'] ?? 1, FILTER_VALIDATE_INT);
$limit = in_array($limitValue, [10, 25, 50, 100], true) ? $limitValue : 10;
$page = max(1, $pageValue === false ? 1 : $pageValue);

if (!in_array($keywordBy, $allowedSearch, true)) {
    $keywordBy = 'all';
}
if (!in_array($orderBy, $allowedOrder, true)) {
    $orderBy = 'accountId';
}
if (!in_array($sortBy, ['ASC', 'DESC'], true)) {
    $sortBy = 'DESC';
}
if (!in_array($status, ['', '0', '1'], true)) {
    $status = '';
}
$levelId = $levelValue === '' ? null : filter_var($levelValue, FILTER_VALIDATE_INT);
if ($levelId === false || ($levelId !== null && $levelId < 1)) {
    $levelId = null;
}

// ---------- Bangun kondisi pencarian dengan parameter terikat ----------
$conditions = [];
$params = [];
if ($keyword !== '') {
    $columns = $keywordBy === 'all' ? ['a.name', 'a.email', 'a.phone'] : ['a.' . $keywordBy];
    $terms = [];
    foreach ($columns as $index => $column) {
        $parameter = ':keyword_' . $index;
        $terms[] = $column . ' LIKE ' . $parameter;
        $params[$parameter] = '%' . $keyword . '%';
    }
    $conditions[] = '(' . implode(' OR ', $terms) . ')';
}
if ($status !== '') {
    $conditions[] = 'a.status = :status';
    $params[':status'] = $status;
}
if ($levelId !== null) {
    $conditions[] = 'a.id_account_level = :level_id';
    $params[':level_id'] = (int) $levelId;
}
$whereSql = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

// ---------- Ambil data, level akses, dan hak tampilan ----------
try {
    $count = $Conn->prepare('SELECT COUNT(*) FROM account AS a' . $whereSql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pageCount = (int) ceil($total / $limit);
    if ($pageCount > 0) {
        $page = min($page, $pageCount);
    }

    $offset = ($page - 1) * $limit;
    $sql = 'SELECT a.accountId, a.name, a.email, a.phone, a.status, a.photo, a.id_account_level, '
        . 'al.level_name FROM account AS a LEFT JOIN account_level AS al '
        . 'ON al.id_account_level = a.id_account_level' . $whereSql
        . ' ORDER BY a.' . $orderBy . ' ' . $sortBy . ', a.accountId DESC LIMIT :limit OFFSET :offset';
    $stmt = $Conn->prepare($sql);
    foreach ($params as $parameter => $value) {
        $stmt->bindValue($parameter, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) {
        $photoName = (string) ($row['photo'] ?? '');
        $photoPath = __DIR__ . '/../../Storage/Img/Account/' . basename($photoName);
        $row['photo_url'] = $photoName !== '' && basename($photoName) === $photoName && is_file($photoPath)
            ? 'Storage/Img/Account/' . rawurlencode($photoName)
            : 'Storage/Img/Account/No-Image.png';
        unset($row['photo']);
    }
    unset($row);

    accountJson([
        'status' => 'success',
        'data' => [
            'rows' => $rows,
            'levels' => accountGetLevels(),
            'permissions' => [
                'detail' => accountHasAccess('Detail Account'),
                'create' => accountHasAccess('Create Account'),
                'update' => accountHasAccess('Update Account'),
                'permission' => accountHasAccess('Update Account Permission'),
                'delete' => accountHasAccess('Delete Account'),
            ],
            'current_account_id' => (int) $SessionIdAkses,
            'total' => $total,
            'page' => $page,
            'page_count' => $pageCount,
            'limit' => $limit,
        ],
    ]);
} catch (Throwable $exception) {
    error_log('[Account list] ' . $exception->getMessage());
    accountJson(['status' => 'error', 'message' => 'The account list could not be loaded.'], 500);
}
