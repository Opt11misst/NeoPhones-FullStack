<?php
// GET /api/categories.php - список категорій з кількістю товарів
declare(strict_types=1);
require __DIR__ . '/db.php';

init_api();

$rows = db()->query(
    'SELECT c.id, c.name, COUNT(p.id) AS products
     FROM categories c LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id ORDER BY c.id'
)->fetchAll();

send_json(array_map(fn($r) => [
    'id' => (int) $r['id'],
    'name' => $r['name'],
    'products' => (int) $r['products'],
], $rows));
