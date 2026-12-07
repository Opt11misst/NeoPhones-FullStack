<?php
// POST /api/promo.php  з тілом {"code": "NEO10"}
//   200 {"valid": true, "code": "NEO10", "discountPercent": 10}
//   404 {"valid": false, "error": "Такого промокоду немає"}
//   410 {"valid": false, "error": "Промокод уже використано"} - вичерпано ліміт використань
//   400 - некоректний запит (немає коду, не JSON)
declare(strict_types=1);
require __DIR__ . '/db.php';

init_api(['POST']);

$body = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($body) || !isset($body['code']) || !is_string($body['code'])) {
    send_json(['valid' => false, 'error' => 'Передайте JSON виду {"code": "..."}'], 400);
}

$code = mb_strtoupper(trim($body['code']), 'UTF-8');
if ($code === '' || mb_strlen($code) > 32) {
    send_json(['valid' => false, 'error' => 'Введіть промокод'], 400);
}

$st = db()->prepare('SELECT code, discount_percent, max_uses, used_count FROM promo_codes WHERE code = ? AND active = 1');
$st->execute([$code]);
$row = $st->fetch();

if (!$row) {
    send_json(['valid' => false, 'error' => 'Такого промокоду немає'], 404);
}

if ($row['max_uses'] !== null && (int) $row['used_count'] >= (int) $row['max_uses']) {
    send_json(['valid' => false, 'error' => 'Промокод уже використано'], 410);
}

send_json([
    'valid' => true,
    'code' => $row['code'],
    'discountPercent' => (int) $row['discount_percent'],
]);
