<?php
// Заповнення БД даними з products.seed.json.
// Запуск з папки backend:  php database/seed.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Лише з командного рядка');
}

$dbFile = __DIR__ . '/shop.sqlite';
$data = json_decode(file_get_contents(__DIR__ . '/products.seed.json'), true, 512, JSON_THROW_ON_ERROR);

$pdo = new PDO('sqlite:' . $dbFile, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));

$pdo->beginTransaction();

$catIds = [];
$insCat = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
$insProd = $pdo->prepare('INSERT INTO products (id, name, category_id, image, image_hover, specs) VALUES (?, ?, ?, ?, ?, ?)');
$insVar = $pdo->prepare('INSERT INTO variants (id, product_id, memory, version, price, in_stock) VALUES (?, ?, ?, ?, ?, ?)');
$insHl = $pdo->prepare('INSERT INTO highlights (product_id, position, text) VALUES (?, ?, ?)');

foreach ($data as $p) {
    if (!isset($catIds[$p['category']])) {
        $insCat->execute([$p['category']]);
        $catIds[$p['category']] = (int) $pdo->lastInsertId();
    }
    $insProd->execute([
        $p['id'], $p['name'], $catIds[$p['category']],
        $p['image'], $p['imageHover'] ?? null, $p['specs'] ?? '',
    ]);
    foreach ($p['variants'] as $v) {
        $insVar->execute([$v['id'], $p['id'], $v['memory'], $v['version'], $v['price'], $v['inStock'] ? 1 : 0]);
    }
    foreach (($p['highlights'] ?? []) as $i => $text) {
        $insHl->execute([$p['id'], $i, $text]);
    }
}

// єдиний промокод магазину: знижка 10%, можна використати лише 1 раз (max_uses)
$pdo->prepare('INSERT INTO promo_codes (code, discount_percent, active, max_uses) VALUES (?, ?, 1, ?)')->execute(['NEO10', 10, 1]);

$pdo->commit();

$n = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$m = $pdo->query('SELECT COUNT(*) FROM variants')->fetchColumn();
echo "Готово: товарів $n, варіантів $m, категорій " . count($catIds) . "\n";
