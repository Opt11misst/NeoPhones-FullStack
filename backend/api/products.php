<?php
// GET /api/products.php                      - весь каталог
// GET /api/products.php?id=3                 - один товар
// GET /api/products.php?category=Складані    - фільтр за категорією
// GET /api/products.php?q=oppo               - пошук за назвою/характеристиками
// GET /api/products.php?inStock=1            - лише ті, що є в наявності
// GET /api/products.php?sort=price_asc|price_desc  - сортування за мінімальною ціною
declare(strict_types=1);
require __DIR__ . '/db.php';

init_api();
$pdo = db();

$where = [];
$params = [];

if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        send_json(['error' => 'id має бути додатним цілим числом'], 400);
    }
    $where[] = 'p.id = :id';
    $params[':id'] = $id;
}
if (!empty($_GET['category'])) {
    $where[] = 'c.name = :category';
    $params[':category'] = (string) $_GET['category'];
}
if (isset($_GET['q']) && trim((string) $_GET['q']) !== '') {
    $where[] = "(lower_u(p.name) LIKE :q ESCAPE '\\' OR lower_u(p.specs) LIKE :q ESCAPE '\\')";
    $needle = mb_strtolower(trim((string) $_GET['q']), 'UTF-8');
    $params[':q'] = '%' . addcslashes($needle, '%_\\') . '%';
}
if (!empty($_GET['inStock'])) {
    $where[] = 'EXISTS (SELECT 1 FROM variants v WHERE v.product_id = p.id AND v.in_stock = 1)';
}

$minPrice = '(SELECT MIN(price) FROM variants v WHERE v.product_id = p.id)';
$order = match ($_GET['sort'] ?? '') {
    'price_asc' => "$minPrice ASC, p.id",
    'price_desc' => "$minPrice DESC, p.id",
    default => 'p.id',
};

$sql = 'SELECT p.id, p.name, c.name AS category, p.image, p.image_hover, p.specs
        FROM products p JOIN categories c ON c.id = p.category_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . " ORDER BY $order";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (isset($_GET['id']) && !$rows) {
    send_json(['error' => 'Товар не знайдено'], 404);
}

// варіанти та переваги тягнемо одним запитом на всі знайдені товари
$ids = array_column($rows, 'id');
$variants = [];
$highlights = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));

    $st = $pdo->prepare("SELECT id, product_id, memory, version, price, in_stock
                         FROM variants WHERE product_id IN ($in) ORDER BY product_id, price, id");
    $st->execute($ids);
    foreach ($st as $v) {
        $variants[$v['product_id']][] = [
            'id' => $v['id'],
            'memory' => $v['memory'],
            'version' => $v['version'],
            'price' => (int) $v['price'],
            'inStock' => (bool) $v['in_stock'],
        ];
    }

    $st = $pdo->prepare("SELECT product_id, text FROM highlights WHERE product_id IN ($in) ORDER BY product_id, position");
    $st->execute($ids);
    foreach ($st as $h) {
        $highlights[$h['product_id']][] = $h['text'];
    }
}

$result = array_map(function (array $r) use ($variants, $highlights): array {
    $item = [
        'id' => (int) $r['id'],
        'name' => $r['name'],
        'category' => $r['category'],
        'image' => $r['image'],
    ];
    if ($r['image_hover'] !== null) {
        $item['imageHover'] = $r['image_hover'];
    }
    $item['specs'] = $r['specs'];
    $item['variants'] = $variants[$r['id']] ?? [];
    $item['highlights'] = $highlights[$r['id']] ?? [];
    return $item;
}, $rows);

send_json(isset($_GET['id']) ? $result[0] : $result);
