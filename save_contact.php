<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/config.php';

function clean(string $s, int $maxLen): string {
    $s = trim($s);
    $s = preg_replace('/\s+/u', ' ', $s) ?? '';
    return mb_substr($s, 0, $maxLen);
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $name = clean($_POST['name'] ?? '', 100);
    $phone = clean($_POST['phone'] ?? '', 30);
    $city = clean($_POST['city'] ?? '', 100);

    if ($name === '' || $phone === '' || $city === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Заповни всі поля'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!preg_match('/^[0-9+\-\s()]{5,30}$/', $phone)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Некоректний телефон'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO contacts (name, phone, city) VALUES (:name, :phone, :city)');
    $stmt->execute([':name' => $name, ':phone' => $phone, ':city' => $city]);

    echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}