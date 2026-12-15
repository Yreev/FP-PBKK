-- =============================================================================
-- ShopEase Full E-Commerce (Final Project PBKK — CodeIgniter 4)
-- Target DBMS: PostgreSQL 15+ (Supabase / Neon / Render PostgreSQL Ready)
-- Catatan: Alternatif dari `php spark migrate --force` untuk impor manual SQL Editor Supabase.
-- =============================================================================

CREATE TABLE IF NOT EXISTS users (
    id_user SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'admin', 'operator')),
    phone VARCHAR(20),
    address TEXT,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);

CREATE TABLE IF NOT EXISTS categories (
    id_category SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(40) NOT NULL DEFAULT 'tag',
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id_product SERIAL PRIMARY KEY,
    id_category INT NOT NULL REFERENCES categories(id_category) ON UPDATE CASCADE ON DELETE RESTRICT,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT,
    price NUMERIC(12, 2) NOT NULL DEFAULT 0.00 CHECK (price >= 0),
    original_price NUMERIC(12, 2),
    stock INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
    sold INT NOT NULL DEFAULT 0 CHECK (sold >= 0),
    badge VARCHAR(50),
    fallback_image VARCHAR(255),
    status VARCHAR(20) NOT NULL DEFAULT 'tersedia' CHECK (status IN ('tersedia', 'tidak_tersedia')),
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_products_category ON products(id_category);
CREATE INDEX IF NOT EXISTS idx_products_status ON products(status);

CREATE TABLE IF NOT EXISTS product_images (
    id_image SERIAL PRIMARY KEY,
    id_product INT NOT NULL REFERENCES products(id_product) ON UPDATE CASCADE ON DELETE CASCADE,
    image VARCHAR(255) NOT NULL,
    is_primary SMALLINT NOT NULL DEFAULT 0,
    created_at TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_product_images_product ON product_images(id_product);

CREATE TABLE IF NOT EXISTS addresses (
    id_address SERIAL PRIMARY KEY,
    id_user INT NOT NULL REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE CASCADE,
    label VARCHAR(50) NOT NULL DEFAULT 'Rumah',
    recipient_name VARCHAR(100) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(80) NOT NULL,
    province VARCHAR(80) NOT NULL,
    postal_code VARCHAR(15) NOT NULL,
    is_default SMALLINT NOT NULL DEFAULT 0,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_addresses_user ON addresses(id_user);

CREATE TABLE IF NOT EXISTS carts (
    id_cart SERIAL PRIMARY KEY,
    id_user INT NOT NULL UNIQUE REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE CASCADE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);

CREATE TABLE IF NOT EXISTS cart_items (
    id_cart_item SERIAL PRIMARY KEY,
    id_cart INT NOT NULL REFERENCES carts(id_cart) ON UPDATE CASCADE ON DELETE CASCADE,
    id_product INT NOT NULL REFERENCES products(id_product) ON UPDATE CASCADE ON DELETE CASCADE,
    quantity INT NOT NULL DEFAULT 1 CHECK (quantity >= 1),
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE (id_cart, id_product)
);

CREATE TABLE IF NOT EXISTS orders (
    id_order SERIAL PRIMARY KEY,
    id_user INT NOT NULL REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE RESTRICT,
    id_address INT REFERENCES addresses(id_address) ON UPDATE CASCADE ON DELETE SET NULL,
    order_number VARCHAR(40) NOT NULL UNIQUE,
    recipient_name VARCHAR(100) NOT NULL,
    recipient_phone VARCHAR(25) NOT NULL,
    shipping_address TEXT NOT NULL,
    shipping_city VARCHAR(80) NOT NULL,
    shipping_province VARCHAR(80) NOT NULL,
    shipping_postal_code VARCHAR(15) NOT NULL,
    shipping_method VARCHAR(40) NOT NULL DEFAULT 'reguler',
    subtotal NUMERIC(12, 2) NOT NULL DEFAULT 0.00,
    shipping_cost NUMERIC(12, 2) NOT NULL DEFAULT 0.00,
    total NUMERIC(12, 2) NOT NULL DEFAULT 0.00,
    order_status VARCHAR(30) NOT NULL DEFAULT 'pending_payment'
        CHECK (order_status IN ('pending_payment', 'waiting_verification', 'processing', 'shipped', 'completed', 'cancelled')),
    notes TEXT,
    cancelled_reason TEXT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_orders_user ON orders(id_user);
CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(order_status);

CREATE TABLE IF NOT EXISTS order_items (
    id_order_item SERIAL PRIMARY KEY,
    id_order INT NOT NULL REFERENCES orders(id_order) ON UPDATE CASCADE ON DELETE CASCADE,
    id_product INT REFERENCES products(id_product) ON UPDATE CASCADE ON DELETE SET NULL,
    product_name VARCHAR(150) NOT NULL,
    price NUMERIC(12, 2) NOT NULL DEFAULT 0.00,
    quantity INT NOT NULL DEFAULT 1 CHECK (quantity >= 1),
    subtotal NUMERIC(12, 2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_order_items_order ON order_items(id_order);

CREATE TABLE IF NOT EXISTS payments (
    id_payment SERIAL PRIMARY KEY,
    id_order INT NOT NULL UNIQUE REFERENCES orders(id_order) ON UPDATE CASCADE ON DELETE CASCADE,
    method VARCHAR(60) NOT NULL DEFAULT 'transfer_bca',
    amount NUMERIC(12, 2) NOT NULL DEFAULT 0.00,
    proof_file VARCHAR(255),
    payment_status VARCHAR(30) NOT NULL DEFAULT 'unpaid'
        CHECK (payment_status IN ('unpaid', 'submitted', 'verified', 'rejected')),
    rejection_note TEXT,
    verified_by INT REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE SET NULL,
    verified_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_payments_status ON payments(payment_status);

CREATE TABLE IF NOT EXISTS shipments (
    id_shipment SERIAL PRIMARY KEY,
    id_order INT NOT NULL UNIQUE REFERENCES orders(id_order) ON UPDATE CASCADE ON DELETE CASCADE,
    courier VARCHAR(80),
    tracking_number VARCHAR(100),
    shipment_status VARCHAR(30) NOT NULL DEFAULT 'pending'
        CHECK (shipment_status IN ('pending', 'packed', 'shipped', 'delivered')),
    shipped_at TIMESTAMP,
    delivered_at TIMESTAMP,
    updated_by INT REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE SET NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);

CREATE TABLE IF NOT EXISTS order_status_logs (
    id_log SERIAL PRIMARY KEY,
    id_order INT NOT NULL REFERENCES orders(id_order) ON UPDATE CASCADE ON DELETE CASCADE,
    actor_id INT REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE SET NULL,
    actor_role VARCHAR(20) NOT NULL DEFAULT 'system',
    event_type VARCHAR(30) NOT NULL DEFAULT 'order',
    from_status VARCHAR(30),
    to_status VARCHAR(30) NOT NULL,
    note TEXT,
    created_at TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_logs_order ON order_status_logs(id_order);
