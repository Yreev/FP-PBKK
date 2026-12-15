-- =============================================================================
-- ShopEase Full E-Commerce (Final Project PBKK — CodeIgniter 4)
-- Target DBMS: MySQL 8.0+ / MariaDB 10.6+
-- Database: db_shopease (12 Tabel Lengkap sesuai PRD v1.0)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS db_shopease
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE db_shopease;

CREATE TABLE IF NOT EXISTS users (
    id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'customer',
    phone VARCHAR(20) NULL,
    address TEXT NULL,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS categories (
    id_category INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT NULL,
    icon VARCHAR(40) NOT NULL DEFAULT 'tag',
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS products (
    id_product INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_category INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT NULL,
    price DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    original_price DECIMAL(12, 2) NULL,
    stock INT NOT NULL DEFAULT 0,
    sold INT NOT NULL DEFAULT 0,
    badge VARCHAR(50) NULL,
    fallback_image VARCHAR(255) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'tersedia',
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    INDEX idx_products_category (id_category),
    INDEX idx_products_status (status),
    CONSTRAINT fk_product_category FOREIGN KEY (id_category)
        REFERENCES categories(id_category) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS product_images (
    id_image INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_product INT UNSIGNED NOT NULL,
    image VARCHAR(255) NOT NULL,
    is_primary SMALLINT NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    INDEX idx_product_images_product (id_product),
    CONSTRAINT fk_image_product FOREIGN KEY (id_product)
        REFERENCES products(id_product) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS addresses (
    id_address INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL,
    label VARCHAR(50) NOT NULL DEFAULT 'Rumah',
    recipient_name VARCHAR(100) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(80) NOT NULL,
    province VARCHAR(80) NOT NULL,
    postal_code VARCHAR(15) NOT NULL,
    is_default SMALLINT NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    INDEX idx_addresses_user (id_user),
    CONSTRAINT fk_address_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS carts (
    id_cart INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL UNIQUE,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_cart_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cart_items (
    id_cart_item INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_cart INT UNSIGNED NOT NULL,
    id_product INT UNSIGNED NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    UNIQUE KEY uq_cart_product (id_cart, id_product),
    CONSTRAINT fk_cart_item_cart FOREIGN KEY (id_cart)
        REFERENCES carts(id_cart) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_cart_item_product FOREIGN KEY (id_product)
        REFERENCES products(id_product) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS orders (
    id_order INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL,
    id_address INT UNSIGNED NULL,
    order_number VARCHAR(40) NOT NULL UNIQUE,
    recipient_name VARCHAR(100) NOT NULL,
    recipient_phone VARCHAR(25) NOT NULL,
    shipping_address TEXT NOT NULL,
    shipping_city VARCHAR(80) NOT NULL,
    shipping_province VARCHAR(80) NOT NULL,
    shipping_postal_code VARCHAR(15) NOT NULL,
    shipping_method VARCHAR(40) NOT NULL DEFAULT 'reguler',
    subtotal DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    shipping_cost DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    order_status VARCHAR(30) NOT NULL DEFAULT 'pending_payment',
    notes TEXT NULL,
    cancelled_reason TEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    INDEX idx_orders_user (id_user),
    INDEX idx_orders_status (order_status),
    CONSTRAINT fk_order_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_order_address FOREIGN KEY (id_address)
        REFERENCES addresses(id_address) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id_order_item INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_order INT UNSIGNED NOT NULL,
    id_product INT UNSIGNED NULL,
    product_name VARCHAR(150) NOT NULL,
    price DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    quantity INT NOT NULL DEFAULT 1,
    subtotal DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    created_at DATETIME NULL,
    INDEX idx_order_items_order (id_order),
    CONSTRAINT fk_order_item_order FOREIGN KEY (id_order)
        REFERENCES orders(id_order) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_item_product FOREIGN KEY (id_product)
        REFERENCES products(id_product) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS payments (
    id_payment INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_order INT UNSIGNED NOT NULL UNIQUE,
    method VARCHAR(60) NOT NULL DEFAULT 'transfer_bca',
    amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    proof_file VARCHAR(255) NULL,
    payment_status VARCHAR(30) NOT NULL DEFAULT 'unpaid',
    rejection_note TEXT NULL,
    verified_by INT UNSIGNED NULL,
    verified_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    INDEX idx_payments_status (payment_status),
    CONSTRAINT fk_payment_order FOREIGN KEY (id_order)
        REFERENCES orders(id_order) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_payment_verifier FOREIGN KEY (verified_by)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS shipments (
    id_shipment INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_order INT UNSIGNED NOT NULL UNIQUE,
    courier VARCHAR(80) NULL,
    tracking_number VARCHAR(100) NULL,
    shipment_status VARCHAR(30) NOT NULL DEFAULT 'pending',
    shipped_at DATETIME NULL,
    delivered_at DATETIME NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_shipment_order FOREIGN KEY (id_order)
        REFERENCES orders(id_order) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_shipment_updater FOREIGN KEY (updated_by)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS order_status_logs (
    id_log INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_order INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NULL,
    actor_role VARCHAR(20) NOT NULL DEFAULT 'system',
    event_type VARCHAR(30) NOT NULL DEFAULT 'order',
    from_status VARCHAR(30) NULL,
    to_status VARCHAR(30) NOT NULL,
    note TEXT NULL,
    created_at DATETIME NULL,
    INDEX idx_logs_order (id_order),
    CONSTRAINT fk_log_order FOREIGN KEY (id_order)
        REFERENCES orders(id_order) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_log_actor FOREIGN KEY (actor_id)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
