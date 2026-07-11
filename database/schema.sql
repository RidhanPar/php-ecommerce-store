-- Schema and seed data for the PHP Store demo.
-- Run this once against an empty database. The Docker setup loads it
-- automatically; for a manual setup see the README.

CREATE DATABASE IF NOT EXISTS shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shop;

-- Prices are stored in pence as integers to avoid floating point rounding.
CREATE TABLE IF NOT EXISTS products (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    price       INT UNSIGNED NOT NULL,      -- pence
    stock       INT UNSIGNED NOT NULL DEFAULT 0,
    image       VARCHAR(32) NOT NULL DEFAULT '',
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_name  VARCHAR(120) NOT NULL,
    customer_email VARCHAR(160) NOT NULL,
    total          INT UNSIGNED NOT NULL,   -- pence
    created_at     DATETIME NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Each order has many items. We copy the product name and unit price onto the
-- item at purchase time so the order is a faithful record even if the product
-- is later renamed, repriced, or deleted.
CREATE TABLE IF NOT EXISTS order_items (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id     INT UNSIGNED NOT NULL,
    product_id   INT UNSIGNED NOT NULL,
    product_name VARCHAR(160) NOT NULL,
    unit_price   INT UNSIGNED NOT NULL,     -- pence
    quantity     INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_id (order_id),
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed catalogue. Emoji stand in for product photos so the demo needs no image
-- files.
INSERT INTO products (name, description, price, stock, image) VALUES
('Wireless Headphones', 'Over-ear headphones with active noise cancelling and a 30 hour battery.', 8999, 12, '🎧'),
('Mechanical Keyboard', 'Compact 75 percent keyboard with hot swappable switches and PBT keycaps.', 11999, 8, '⌨️'),
('USB-C Hub', 'Seven in one hub with HDMI, card reader, and 100W passthrough charging.', 3499, 25, '🔌'),
('Ergonomic Mouse', 'Vertical mouse designed to reduce wrist strain during long sessions.', 4599, 0, '🖱️'),
('27 inch Monitor', 'QHD IPS display with a 144Hz refresh rate and a height adjustable stand.', 24999, 5, '🖥️'),
('Desk Lamp', 'Dimmable LED lamp with adjustable colour temperature and a USB port.', 2999, 30, '💡'),
('Webcam 1080p', 'Full HD webcam with a built in privacy shutter and dual microphones.', 5499, 15, '📷'),
('Laptop Stand', 'Aluminium stand that raises your laptop to eye level for better posture.', 3299, 20, '💻');
