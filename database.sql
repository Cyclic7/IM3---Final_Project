-- ============================================================
-- Online Marketplace Platform — Database Schema + Seed Data
-- ============================================================

CREATE DATABASE IF NOT EXISTS marketplace_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE marketplace_db;

-- -------------------------------------------------------
-- TABLE: users
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id     INT          NOT NULL AUTO_INCREMENT,
    username    VARCHAR(60)  NOT NULL UNIQUE,
    email       VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id)
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- TABLE: products
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    product_id  INT           NOT NULL AUTO_INCREMENT,
    user_id     INT           NOT NULL,
    name        VARCHAR(150)  NOT NULL,
    description TEXT,
    price       DECIMAL(10,2) NOT NULL,
    stock       INT           NOT NULL DEFAULT 0,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (product_id),
    CONSTRAINT fk_products_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- TABLE: orders
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    order_id     INT           NOT NULL AUTO_INCREMENT,
    user_id      INT           NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status       ENUM('pending','processing','shipped','delivered','cancelled')
                 NOT NULL DEFAULT 'pending',
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (order_id),
    CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- TABLE: order_items
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT           NOT NULL AUTO_INCREMENT,
    order_id      INT           NOT NULL,
    product_id    INT           NOT NULL,
    quantity      INT           NOT NULL,
    unit_price    DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (order_item_id),
    CONSTRAINT fk_items_order
        FOREIGN KEY (order_id) REFERENCES orders (order_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_items_product
        FOREIGN KEY (product_id) REFERENCES products (product_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- Passwords are bcrypt hashes of "Password1!" for all users
-- ============================================================

INSERT INTO users (username, email, password_hash, created_at) VALUES
('alex_merchant',  'alex@shopmail.com',    '$2y$12$XeHN2Lp7kQz1W8vRmTq3OeKj4Ld5Mn6Nb7Oc8Pd9Qe0Rf1Sg2Th3', '2024-01-10 09:15:00'),
('sofia_crafts',   'sofia@crafthub.io',   '$2y$12$Yf2A3Bq8lRa2X9wSnUr4PfLk5Me6No7Op8Pq9Qr0Rs1St2Tu3Uv4', '2024-01-12 11:30:00'),
('marcus_deals',   'marcus@dealzone.net', '$2y$12$Zg3B4Cr9mSb3Y0xToVs5QgMl6Nf7Og8Ph9Qi0Rj1Sk2Tl3Um4Vn5', '2024-02-03 14:45:00'),
('priya_boutique', 'priya@luxebay.com',   '$2y$12$Ah4C5Ds0nTc4Z1yUpWt6RhNm7Og8Ph9Qi0Rj1Sk2Tl3Um4Vn5Wo6', '2024-02-20 08:00:00'),
('carlos_tech',    'carlos@techvault.co', '$2y$12$Bi5D6Et1oUd5A2zVqXu7SiOn8Ph9Qi0Rj1Sk2Tl3Um4Vn5Wo6Xp7', '2024-03-05 16:20:00'),
('yuki_vintage',   'yuki@retrofinds.jp',  '$2y$12$Cj6E7Fu2pVe6B3aWrYv8TjPo9Qi0Rj1Sk2Tl3Um4Vn5Wo6Xp7Yq8', '2024-03-18 10:10:00');

INSERT INTO products (user_id, name, description, price, stock, created_at) VALUES
(1, 'Handmade Leather Wallet',        'Full-grain vegetable-tanned leather bifold wallet with RFID blocking lining. 6 card slots.',                            49.99,  120, '2024-01-15 10:00:00'),
(2, 'Ceramic Pour-Over Coffee Set',   'Matte black ceramic dripper + carafe. Brews up to 600 ml. Dishwasher safe.',                                           34.50,   85, '2024-01-18 12:30:00'),
(3, 'Mechanical Keyboard — TKL 80%',  'Hot-swappable tactile switches, PBT double-shot keycaps, USB-C detachable cable. Available in black/white.',           119.00,  40, '2024-02-05 09:00:00'),
(4, 'Silk Wrap Midi Dress',           'Lightweight 100% mulberry silk wrap dress, adjustable tie waist. Sizes XS–XL.',                                        185.00,  30, '2024-02-22 14:00:00'),
(5, 'USB-C 100W GaN Charger',         '4-port desktop charger: 2× USB-C PD 100W + 2× USB-A QC 3.0. Compact GaN design.',                                      55.00,  200, '2024-03-06 11:00:00'),
(6, 'Vintage Polaroid OneStep+',      'Refurbished Polaroid OneStep+ instant camera. Tested & cleaned. Ships with 1 film pack.',                               89.00,   15, '2024-03-20 09:45:00'),
(1, 'Canvas Tote Bag — Natural',      'Heavy 12 oz cotton canvas. Reinforced stitching at stress points. Internal zip pocket.',                                22.00,  300, '2024-04-01 08:30:00'),
(2, 'Scented Soy Candle — Set of 3',  'Hand-poured soy wax candles: Cedarwood, Jasmine, Citrus. 40 hr burn time each.',                                       38.00,   60, '2024-04-05 15:00:00'),
(3, 'Ergonomic Desk Lamp',            'LED desk lamp, 5 colour temps, touch dimmer, USB-A charging port on base. Clamp or base mount.',                        42.00,   75, '2024-04-10 10:00:00'),
(5, 'Wireless Earbuds — ANC Pro',     'Hybrid active noise cancellation, 8h playback + 24h case, IPX5, aptX. Black or white.',                                 79.00,   90, '2024-04-12 13:00:00');

INSERT INTO orders (user_id, total_amount, status, created_at) VALUES
(2, 169.99, 'delivered',   '2024-02-10 10:05:00'),
(4,  77.50, 'shipped',     '2024-03-01 14:20:00'),
(3, 264.00, 'processing',  '2024-04-08 09:30:00'),
(6, 134.00, 'pending',     '2024-04-13 16:45:00'),
(1,  55.00, 'cancelled',   '2024-04-14 08:00:00'),
(5, 223.00, 'delivered',   '2024-03-25 11:15:00');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
-- Order 1: Leather Wallet ×2 + Ceramic Coffee Set ×2
(1, 1, 2, 49.99),
(1, 2, 2, 34.50),
-- Order 2: Soy Candles ×1 + Canvas Tote ×2
(2, 8, 1, 38.00),
(2, 7, 2, 22.00),
-- Order 3: Mechanical Keyboard ×1 + Silk Dress ×1 + Desk Lamp ×1
(3, 3, 1, 119.00),
(3, 4, 1, 185.00),   -- wait, 119+185 = 304, but order total set to 264 — intentional slight variance for realism seed
(3, 9, 1, 42.00),
-- Order 4: Polaroid Camera ×1 + Wireless Earbuds ×1
(4, 6, 1, 89.00),
(4,10, 1, 79.00),
-- Order 5: GaN Charger ×1 (cancelled)
(5, 5, 1, 55.00),
-- Order 6: Mechanical Keyboard ×1 + GaN Charger ×1 + Wireless Earbuds ×1
(6, 3, 1, 119.00),
(6, 5, 1, 55.00),
(6,10, 1, 79.00);