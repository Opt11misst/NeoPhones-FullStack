<?php
// Скидає лічильник використань промокоду (для повторного показу/тестування).
// Запуск з папки backend:  php database/reset-promo.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Лише з командного рядка');
}

$pdo = new PDO('sqlite:' . __DIR__ . '/shop.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$n = $pdo->exec('UPDATE promo_codes SET used_count = 0');
echo "Лічильник використань скинуто ($n код.)\n";
