-- Схема БД магазину NeoPhones (SQLite)
PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS promo_codes;
DROP TABLE IF EXISTS highlights;
DROP TABLE IF EXISTS variants;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;

CREATE TABLE categories (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE products (
    id          INTEGER PRIMARY KEY,
    name        TEXT    NOT NULL,
    category_id INTEGER NOT NULL REFERENCES categories(id),
    image       TEXT    NOT NULL,
    image_hover TEXT,
    specs       TEXT    NOT NULL DEFAULT ''
);

-- варіанти товару: пам'ять x версія, кожен зі своєю ціною та наявністю
CREATE TABLE variants (
    id         TEXT    PRIMARY KEY,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    memory     TEXT    NOT NULL,
    version    TEXT,
    price      INTEGER NOT NULL CHECK (price >= 0),
    in_stock   INTEGER NOT NULL DEFAULT 1 CHECK (in_stock IN (0, 1))
);

CREATE TABLE highlights (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    position   INTEGER NOT NULL,
    text       TEXT    NOT NULL
);

-- промокоди: у магазині є лише один код, який має ліміт використань
-- max_uses NULL = без ліміту; used_count збільшується при кожному оформленому замовленні
CREATE TABLE promo_codes (
    code             TEXT    PRIMARY KEY,
    discount_percent INTEGER NOT NULL CHECK (discount_percent BETWEEN 1 AND 90),
    active           INTEGER NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
    max_uses         INTEGER CHECK (max_uses IS NULL OR max_uses >= 1),
    used_count       INTEGER NOT NULL DEFAULT 0 CHECK (used_count >= 0)
);

CREATE TABLE orders (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT    NOT NULL,
    phone      TEXT    NOT NULL,
    email      TEXT    NOT NULL,
    delivery   TEXT    NOT NULL CHECK (delivery IN ('np', 'pickup')),
    city       TEXT    NOT NULL DEFAULT '',
    comment    TEXT    NOT NULL DEFAULT '',
    promo_code TEXT    REFERENCES promo_codes(code),
    subtotal   INTEGER NOT NULL,
    discount   INTEGER NOT NULL DEFAULT 0,
    total      INTEGER NOT NULL,
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- ціна фіксується на момент замовлення
CREATE TABLE order_items (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    variant_id TEXT    NOT NULL REFERENCES variants(id),
    qty        INTEGER NOT NULL CHECK (qty BETWEEN 1 AND 99),
    price      INTEGER NOT NULL
);

CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_variants_product  ON variants(product_id);
CREATE INDEX idx_highlights_product ON highlights(product_id);
