<?php
    // Bootstrap dan helper bersama untuk fitur Referensi Episode Perawatan.
    if (ob_get_level() === 0) {
        ob_start();
    }
    require_once __DIR__ . '/../../_Config/Connection.php';
    require_once __DIR__ . '/../../_Config/Session.php';
    require_once __DIR__ . '/../../_Config/Helper.php';

    // ---------- Konstanta fitur ----------
    const EPISODE_REFERENCE_TABLE      = 'episode_of_care_reference';
    const EPISODE_FIELD_MAX_LENGTH     = 255;
    const EPISODE_SELECT2_PAGE_SIZE    = 10;

    // ---------- Helper escaping, izin, dan respons ----------
    function episodeEscape($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    function episodeHasAccess(string $feature): bool
    {
        global $Conn, $SessionIdAkses;
        return !empty($SessionIdAkses)
            && GetStatusAccess($Conn, (int)$SessionIdAkses, $feature);
    }

    function episodeJson(array $payload): void
    {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    function episodeInput(string $key): string
    {
        return trim((string)($_POST[$key] ?? ''));
    }

    // ---------- Helper akses data ----------
    function episodeGetRecord(int $id): ?array
    {
        global $Conn;
        $stmt = $Conn->prepare(
            'SELECT EpisodeOfCareReferenceId, EpisodeOfCareReferenceCategory, EpisodeOfCareReferenceName,
                    EpisodeOfCareReferenceDisplay, EpisodeOfCareReferenceCode, EpisodeOfCareReferenceSystem,
                    CreateBy, CreateAt, UpdateBy, UpdateAt
             FROM episode_of_care_reference WHERE EpisodeOfCareReferenceId = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    function episodeCodeExists(string $code, int $excludeId = 0): bool
    {
        global $Conn;
        $sql = 'SELECT 1 FROM episode_of_care_reference WHERE EpisodeOfCareReferenceCode = :code';
        $params = [':code' => $code];
        if ($excludeId > 0) {
            $sql .= ' AND EpisodeOfCareReferenceId <> :id';
            $params[':id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $Conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    // ---------- Helper validasi ----------
    function episodeIsValidUrl(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    function episodeIsOverLength(string $value): bool
    {
        return mb_strlen($value, 'UTF-8') > EPISODE_FIELD_MAX_LENGTH;
    }

    // ---------- Helper waktu ----------
    function episodeFormatDateTime($value): string
    {
        if (empty($value)) {
            return '-';
        }
        $timezoneName = $_SESSION['SessionUserTimezone'] ?? 'UTC';
        try {
            $timezone = new DateTimeZone($timezoneName);
        } catch (Throwable) {
            $timezone = new DateTimeZone('UTC');
        }
        try {
            $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string)$value, new DateTimeZone('UTC'));
            return $date ? $date->setTimezone($timezone)->format('d/m/Y H:i T') : '-';
        } catch (Throwable) {
            return '-';
        }
    }

    // ---------- Data referensi kategori untuk Select2 ----------
    function episodeSelect2Categories(string $keyword = '', int $page = 1): array
    {
        global $Conn;
        $limit  = EPISODE_SELECT2_PAGE_SIZE;
        $page   = max(1, $page);
        $offset = ($page - 1) * $limit;
        $where  = "WHERE EpisodeOfCareReferenceCategory <> ''";
        $params = [];
        if ($keyword !== '') {
            $where .= ' AND LOWER(EpisodeOfCareReferenceCategory) LIKE :keyword';
            $params[':keyword'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        }

        $countStmt = $Conn->prepare(
            'SELECT COUNT(DISTINCT EpisodeOfCareReferenceCategory) FROM episode_of_care_reference ' . $where
        );
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $stmt = $Conn->prepare(
            'SELECT DISTINCT EpisodeOfCareReferenceCategory AS category
             FROM episode_of_care_reference ' . $where . '
             ORDER BY EpisodeOfCareReferenceCategory ASC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        foreach ($rows as $row) {
            $results[] = [
                'id'   => $row['category'],
                'text' => $row['category'],
            ];
        }

        return [
            'results'    => $results,
            'pagination' => ['more' => count($results) === $limit && $offset + count($results) < $total],
        ];
    }

    // ---------- Kumpulkan dan validasi input form ----------
    function episodeCollectInput(): array
    {
        return [
            'category' => episodeInput('kategori_episode'),
            'name'     => episodeInput('nama_episode'),
            'display'  => episodeInput('display_episode'),
            'code'     => episodeInput('kode_episode'),
            'system'   => episodeInput('sistem_episode'),
        ];
    }

    function episodeValidateInput(array $data, int $excludeId = 0, bool $checkDuplicateCode = true): ?string
    {
        $labels = [
            'category' => 'Kategori episode perawatan',
            'name'     => 'Nama episode perawatan',
            'display'  => 'Display episode perawatan',
            'code'     => 'Kode episode perawatan',
            'system'   => 'Sistem referensi',
        ];
        foreach ($labels as $key => $label) {
            if ($data[$key] === '') {
                return $label . ' wajib diisi.';
            }
            if (episodeIsOverLength($data[$key])) {
                return $label . ' maksimal ' . EPISODE_FIELD_MAX_LENGTH . ' karakter.';
            }
        }
        if (!episodeIsValidUrl($data['system'])) {
            return 'Sistem referensi harus berbentuk URL yang valid.';
        }
        if ($checkDuplicateCode && episodeCodeExists($data['code'], $excludeId)) {
            return 'Kode episode perawatan sudah digunakan.';
        }
        return null;
    }
