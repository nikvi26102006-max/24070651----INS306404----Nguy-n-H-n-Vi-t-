-- Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 13 - Authentication System | Date: 2026-12-13

CREATE DATABASE IF NOT EXISTS product_app
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE product_app;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    category_id INT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed 5 sample categories
INSERT IGNORE INTO categories (id, name, description) VALUES
    (1, 'Electronics', 'Laptops, monitors, audio gear, and everyday computing devices.'),
    (2, 'Accessories', 'Cables, hubs, stands, sleeves, and portable tech add-ons.'),
    (3, 'Books', 'Software engineering, web development, and design reference books.'),
    (4, 'Office Supplies', 'Notebooks, ergonomic desk gear, and workspace organizers.'),
    (5, 'Home & Kitchen', 'Smart lighting, drinkware, and practical desk-side appliances.');

-- Seed 16 sample products across all 5 categories (10 per page -> 2 pages out of the box)
INSERT IGNORE INTO products (id, name, description, price, category_id, image) VALUES
    (1, 'Wireless Noise-Canceling Headphones', 'Over-ear Bluetooth 5.3 headphones with 35-hour battery life and USB-C fast charging.', 189.99, 1, NULL),
    (2, '27-Inch 4K IPS Monitor', 'Ultra-sharp UHD display with 99% sRGB coverage and adjustable ergonomic stand.', 349.00, 1, NULL),
    (3, 'Mechanical Keyboard (Tactile Brown)', 'Compact 75% aluminum mechanical keyboard with hot-swappable tactile switches.', 119.50, 1, NULL),
    (4, 'Ergonomic Wireless Mouse', 'Contoured multi-device Bluetooth mouse with precision scroll wheel and silent clicks.', 69.99, 1, NULL),
    (5, 'USB-C 8-in-1 Multiport Hub', 'Aluminum adapter with 4K HDMI, Gigabit Ethernet, 100W PD passthrough, and SD reader.', 44.95, 2, NULL),
    (6, 'Adjustable Aluminum Laptop Stand', 'Foldable ventilated riser compatible with 13-inch to 17-inch laptops.', 32.50, 2, NULL),
    (7, 'Water-Resistant 15-Inch Laptop Sleeve', 'Padded neoprene sleeve with soft fleece lining and front accessory pocket.', 24.99, 2, NULL),
    (8, 'Braided USB-C to USB-C Cable (2m)', 'Durable nylon-braided 100W power delivery cable for laptops and phones.', 14.99, 2, NULL),
    (9, 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Classic guide to writing readable, maintainable, and testable object-oriented software.', 42.00, 3, NULL),
    (10, 'PHP & MySQL Web Development', 'Comprehensive practical handbook covering modern PHP OOP, PDO, MVC, and security.', 48.50, 3, NULL),
    (11, 'Designing Data-Intensive Applications', 'In-depth look at reliable, scalable, and maintainable data system architectures.', 54.99, 3, NULL),
    (12, 'Hardcover Dot-Grid Engineering Notebook', 'A5 lay-flat notebook with 192 pages of thick 120gsm acid-free dotted paper.', 16.75, 4, NULL),
    (13, 'Minimalist Desk Organizer Tray', 'Bamboo desktop caddy with compartments for pens, sticky notes, and charging cables.', 28.00, 4, NULL),
    (14, 'Extended Stitched Desk Mat', 'Water-repellent vegan leather desk pad measuring 90cm x 40cm for smooth mouse tracking.', 22.90, 4, NULL),
    (15, 'Insulated Stainless Steel Travel Mug', 'Double-wall vacuum tumbler that keeps coffee hot for 8 hours with leakproof lid.', 26.50, 5, NULL),
    (16, 'LED Architect Desk Lamp', 'Dimmable clamp desk lamp with adjustable color temperature and memory timer.', 52.00, 5, NULL);
