<?php
// POST /api/orders.php - оформлення замовлення.
// Тіло: { name, phone, email, delivery: "np"|"pickup", city, comment,
//         items: [{ id: "<id варіанта>", qty: 1 }], promo: "NEO10" (необов'язково) }
// Ціни беруться з БД (клієнту не довіряємо), знижка та ліміт промокоду перевіряються на сервері.
//   201 { number, subtotal, discount, total }
//   422 { error, fields } - дані не пройшли перевірку
//   409 { error, reason }  - товару немає в наявності або промокод вичерпано
declare(strict_types=1);
require __DIR__ . '/db.php';

init_api(['POST']);

$in = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($in)) {
    send_json(['error' => 'Очікується JSON'], 400);
}

// ---------- перевірка полів ----------
$str = fn($k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
$name = $str('name');
$phone = $str('phone');
$email = $str('email');
$delivery = $str('delivery');
$city = $str('city');
$comment = $str('comment');
$promoCode = mb_strtoupper($str('promo'), 'UTF-8');

$fields = [];
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $fields['name'] = "Введіть ім'я (від 2 символів)";
$digits = strlen(preg_replace('/\D/', '', $phone));
if (!preg_match('/^\+?[0-9\s()-]+$/', $phone) || $digits < 10 || $digits > 13) $fields['phone'] = 'Некоректний телефон';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) $fields['email'] = 'Некоректна пошта';
if (!in_array($delivery, ['np', 'pickup'], true)) $fields['delivery'] = 'Оберіть спосіб доставки';
if ($delivery === 'np' && mb_strlen($city) < 2) $fields['city'] = 'Вкажіть місто доставки';
if (mb_strlen($city) > 100) $fields['city'] = 'Занадто довга назва міста';
if (mb_strlen($comment) > 500) $fields['comment'] = 'Коментар до 500 символів';

$items = $in['items'] ?? null;
if (!is_array($items) || !$items || count($items) > 50) {
    $fields['items'] = 'Кошик порожній';
}
if ($fields) {
    send_json(['error' => 'Перевірте дані форми', 'fields' => $fields], 422);
}

// ---------- збираємо кошик (однакові id складаємо) ----------
$qtyById = [];
foreach ($items as $it) {
    $id = is_array($it) ? ($it['id'] ?? null) : null;
    $qty = is_array($it) ? filter_var($it['qty'] ?? null, FILTER_VALIDATE_INT) : false;
    if (!is_string($id) || $qty === false || $qty < 1 || $qty > 99) {
        send_json(['error' => 'Некоректні позиції кошика', 'fields' => ['items' => 'Некоректні позиції кошика']], 422);
    }
    $qtyById[$id] = min(99, ($qtyById[$id] ?? 0) + $qty);
}

$pdo = db();
$pdo->exec('BEGIN IMMEDIATE');   // блокуємо запис: два одночасні замовлення не використають код двічі
try {
    $in2 = implode(',', array_fill(0, count($qtyById), '?'));
    $st = $pdo->prepare("SELECT id, price, in_stock FROM variants WHERE id IN ($in2)");
    $st->execute(array_keys($qtyById));
    $variants = [];
    foreach ($st as $v) $variants[$v['id']] = $v;

    $subtotal = 0;
    foreach ($qtyById as $id => $qty) {
        if (!isset($variants[$id])) {
            $pdo->exec('ROLLBACK');
            send_json(['error' => 'Один із товарів більше не продається', 'reason' => 'unknown_item'], 409);
        }
        if (!(int) $variants[$id]['in_stock']) {
            $pdo->exec('ROLLBACK');
            send_json(['error' => 'Один із товарів закінчився', 'reason' => 'out_of_stock'], 409);
        }
        $subtotal += (int) $variants[$id]['price'] * $qty;
    }

    // ---------- промокод і ліміт використань ----------
    $discount = 0;
    $usedCode = null;
    if ($promoCode !== '') {
        $st = $pdo->prepare('SELECT code, discount_percent FROM promo_codes WHERE code = ? AND active = 1');
        $st->execute([$promoCode]);
        $promo = $st->fetch();
        if (!$promo) {
            $pdo->exec('ROLLBACK');
            send_json(['error' => 'Такого промокоду немає', 'reason' => 'promo_invalid'], 409);
        }
        // атомарно: збільшуємо лічильник, лише якщо ліміт ще не вичерпано
        $up = $pdo->prepare('UPDATE promo_codes SET used_count = used_count + 1
                             WHERE code = ? AND (max_uses IS NULL OR used_count < max_uses)');
        $up->execute([$promo['code']]);
        if ($up->rowCount() !== 1) {
            $pdo->exec('ROLLBACK');
            send_json(['error' => 'Промокод уже використано', 'reason' => 'promo_used'], 409);
        }
        $discount = (int) round($subtotal * (int) $promo['discount_percent'] / 100);
        $usedCode = $promo['code'];
    }
    $total = $subtotal - $discount;

    // ---------- зберігаємо замовлення ----------
    $pdo->prepare('INSERT INTO orders (name, phone, email, delivery, city, comment, promo_code, subtotal, discount, total)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$name, $phone, $email, $delivery, $city, $comment, $usedCode, $subtotal, $discount, $total]);
    $orderId = (int) $pdo->lastInsertId();

    $insItem = $pdo->prepare('INSERT INTO order_items (order_id, variant_id, qty, price) VALUES (?, ?, ?, ?)');
    foreach ($qtyById as $id => $qty) {
        $insItem->execute([$orderId, $id, $qty, (int) $variants[$id]['price']]);
    }
    $pdo->exec('COMMIT');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
    throw $e;
}

send_json([
    'number' => 100000 + $orderId,
    'subtotal' => $subtotal,
    'discount' => $discount,
    'total' => $total,
], 201);
