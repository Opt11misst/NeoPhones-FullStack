<?php
// Спільні функції API: підключення до БД, відповіді JSON, CORS.
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $file = __DIR__ . '/../database/shop.sqlite';
        if (!is_file($file)) {
            send_json(['error' => 'База даних не знайдена. Виконайте: php database/seed.php'], 500);
        }
        $pdo = new PDO('sqlite:' . $file, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        // LIKE у SQLite не розрізняє регістр лише для латиниці, тому для кирилиці робимо свою функцію
        $pdo->sqliteCreateFunction('lower_u', fn($s) => mb_strtolower((string) $s, 'UTF-8'), 1);
    }
    return $pdo;
}

function send_json(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

// CORS (щоб фронтенд з іншого порту, напр. Vite на :5173, міг звертатись до API) + перевірка методу
function init_api(array $methods = ['GET']): void
{
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: ' . implode(', ', $methods) . ', OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    if (!in_array($method, $methods, true)) {
        header('Allow: ' . implode(', ', $methods) . ', OPTIONS');
        send_json(['error' => 'Метод не підтримується, використовуйте ' . implode(' або ', $methods)], 405);
    }

    // будь-яка неперехоплена помилка -> JSON з кодом 500, без витоку деталей
    set_exception_handler(function (Throwable $e): void {
        error_log($e->getMessage());
        send_json(['error' => 'Внутрішня помилка сервера'], 500);
    });
}
