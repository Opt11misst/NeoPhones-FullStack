<<<<<<< HEAD
# NeoPhones: магазин смартфонів (ЛР №3, Frontend + Backend)

Комплексний проєкт: фронтенд на Vue 3 (ЛР №2) отримує каталог з PHP API, який читає дані з бази SQLite.

```
neophones-fullstack/
├── backend/               PHP API + база даних
│   ├── api/
│   │   ├── db.php         підключення до БД (PDO), JSON-відповіді, CORS
│   │   ├── products.php   GET каталог / один товар / фільтри
│   │   └── categories.php GET категорії
│   └── database/
│       ├── schema.sql     схема таблиць
│       ├── products.seed.json  вихідні дані
│       ├── seed.php       заповнення БД з JSON
│       └── shop.sqlite    готова заповнена база
└── frontend/              Vue 3 + Vite (магазин з кошиком)
```

## Запуск (потрібні PHP 8.1+ з pdo_sqlite та Node.js)

Термінал 1, бекенд:

```bash
cd backend
php -S localhost:8000 -t .
```

Перевірка: відкрити http://localhost:8000/api/products.php, має показатись JSON.

Термінал 2, фронтенд:

```bash
cd frontend
npm install
npm run dev
```

Відкрити http://localhost:5173. Якщо бекенд за іншою адресою, скопіювати `.env.example` у `.env` і змінити `VITE_API_URL`.

## Промокод і ліміт використань

Промокод NEO10 (−10%) можна використати лише один раз (поле `max_uses`). Лічильник `used_count` збільшується в момент оформлення замовлення, у транзакції, тому два одночасні замовлення не можуть використати код двічі. Ціни й знижку остаточно рахує сервер, а не браузер. Якщо код вичерпано, `/api/promo.php` відповідає 410, а замовлення з цим кодом 409, і магазин пропонує оформити його без знижки.

Скинути лічильник для повторної демонстрації: `cd backend && php database/reset-promo.php`. Змінити ліміт чи знижку можна в таблиці `promo_codes` (поля `max_uses`, `discount_percent`, `active`).

Пересоздати базу з нуля: `cd backend && php database/seed.php`.

## API

Усі відповіді в JSON (UTF-8). Каталог і категорії доступні лише через GET, промокод лише через POST.

| Запит | Опис |
|---|---|
| `/api/products.php` | увесь каталог |
| `/api/products.php?id=4` | один товар (404, якщо немає; 400, якщо id некоректний) |
| `/api/products.php?category=Складані` | фільтр за категорією |
| `/api/products.php?q=iphone` | пошук за назвою та характеристиками |
| `/api/products.php?inStock=1` | лише товари, що є в наявності |
| `/api/products.php?sort=price_asc` або `price_desc` | сортування за мінімальною ціною |
| `/api/categories.php` | категорії з кількістю товарів |
| `POST /api/promo.php` з тілом `{"code":"NEO10"}` | перевірка промокоду: 200 `{"valid":true,"code":"NEO10","discountPercent":10}`, 404 якщо коду немає, 410 якщо ліміт використань вичерпано, 400 при некоректному запиті |
| `POST /api/orders.php` | оформлення замовлення (позиції, дані покупця, необов'язковий промокод): 201 `{number, subtotal, discount, total}`, 422 помилки полів, 409 товар закінчився або промокод уже використано |

Параметри можна комбінувати. Формат товару:

```json
{
  "id": 2, "name": "OnePlus 15", "category": "Флагмани",
  "image": "img/Oneplus_15/1.png", "specs": "6.78\" · 7300 мАг · 165 Гц",
  "variants": [
    { "id": "oneplus-15-12-256-cn", "memory": "12/256 ГБ", "version": "Китайська", "price": 31999, "inStock": true }
  ],
  "highlights": ["..."]
}
```

## База даних

Таблиці: `promo_codes` (єдиний код NEO10, знижка 10%, `max_uses` = 1), `orders` та `order_items` (замовлення), `categories` (1) → (N) `products` (1) → (N) `variants` та `highlights`. Варіант товару це комбінація пам'яті й версії з власною ціною та наявністю.

## Безпека

- усі запити до БД через PDO з підготовленими виразами (захист від SQL-ін'єкцій);
- вхідні параметри перевіряються (`id` цілий і додатний);
- помилки повертаються як JSON з HTTP-кодами 400/404/405/500, деталі винятків у відповідь не потрапляють.

## Примітка про розгортання

GitHub Pages віддає лише статику і PHP не виконує, тому там працює тільки фронтенд. Для живого бекенду потрібен PHP-хостинг (наприклад, InfinityFree) або локальний запуск; тоді при збірці вказати `VITE_API_URL=https://ваш-домен/api npm run build`.
=======
# NeoPhones-FullStack
This is extended files for neophones shop
>>>>>>> f67dca9eaf40d464a909748ac6aeb99309847dbf
