<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/config.php';

function cut(string $s, int $n): string {
    $s = trim($s);
    $s = preg_replace('/\s+/u', ' ', $s) ?? '';
    return mb_substr($s, 0, $n);
}

try {
    $q = cut((string)($_GET['q'] ?? ''), 100);
    $city = cut((string)($_GET['city'] ?? ''), 100);

    $cacheDir = __DIR__ . '/cache';
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0777, true);
    }

    $cacheKey = sha1($q . '|' . $city);
    $cacheFile = $cacheDir . "/search_{$cacheKey}.json";
    $ttlSeconds = 10;

    if (is_file($cacheFile) && (time() - filemtime($cacheFile) < $ttlSeconds)) {
        echo file_get_contents($cacheFile);
        exit;
    }

    $sql = "SELECT id, name, phone, city, created_at FROM contacts WHERE 1=1";
    $params = [];

    if ($q !== '') {
        $sql .= " AND (name LIKE :q1 OR phone LIKE :q2)";
        $like = '%' . $q . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
    }

    if ($city !== '') {
        $sql .= " AND city LIKE :city";
        $params[':city'] = '%' . $city . '%';
    }

    $sql .= " ORDER BY created_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    $out = json_encode([
        'ok' => true,
        'items' => $items,
        'meta' => [
            'cached' => false,
            'q' => $q,
            'city' => $city,
            'count' => count($items)
        ]
    ], JSON_UNESCAPED_UNICODE);

    file_put_contents($cacheFile, $out);
    echo $out;

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}