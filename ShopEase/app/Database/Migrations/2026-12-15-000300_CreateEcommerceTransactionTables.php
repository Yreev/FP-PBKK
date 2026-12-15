<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEcommerceTransactionTables extends Migration
{
    public function up(): void
    {
        $isSqlite = $this->db->DBDriver === 'SQLite3';

        // 1. Tabel addresses (Buku Alamat Pengiriman Customer)
        $this->forge->addField([
            'id_address' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_user' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'label' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Rumah',
                'null'       => false,
            ],
            'recipient_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 25,
                'null'       => false,
            ],
            'address' => [
                'type' => 'TEXT',
                'null' => false,
            ],
            'city' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => false,
            ],
            'province' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => false,
            ],
            'postal_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
                'null'       => false,
            ],
            'is_default' => [
                'type'    => 'SMALLINT',
                'default' => 0,
                'null'    => false,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_address', true);
        $this->forge->addKey('id_user');
        $this->forge->addForeignKey('id_user', 'users', 'id_user', 'CASCADE', 'CASCADE', $isSqlite ? '' : 'fk_address_user');
        $this->forge->createTable('addresses', true);

        // 2. Tabel carts (Keranjang Persisten per User)
        $this->forge->addField([
            'id_cart' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_user' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_cart', true);
        $this->forge->addUniqueKey('id_user');
        $this->forge->addForeignKey('id_user', 'users', 'id_user', 'CASCADE', 'CASCADE', $isSqlite ? '' : 'fk_cart_user');
        $this->forge->createTable('carts', true);

        // 3. Tabel cart_items
        $this->forge->addField([
            'id_cart_item' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_cart' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'id_product' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'quantity' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 1,
                'null'       => false,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_cart_item', true);
        $this->forge->addUniqueKey(['id_cart', 'id_product']);
        $this->forge->addForeignKey('id_cart', 'carts', 'id_cart', 'CASCADE', 'CASCADE', $isSqlite ? '' : 'fk_cart_item_cart');
        $this->forge->addForeignKey('id_product', 'products', 'id_product', 'CASCADE', 'CASCADE', $isSqlite ? '' : 'fk_cart_item_product');
        $this->forge->createTable('cart_items', true);

        // 4. Tabel orders
        $this->forge->addField([
            'id_order' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_user' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'id_address' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'order_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => false,
            ],
            'recipient_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'recipient_phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 25,
                'null'       => false,
            ],
            'shipping_address' => [
                'type' => 'TEXT',
                'null' => false,
            ],
            'shipping_city' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => false,
            ],
            'shipping_province' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => false,
            ],
            'shipping_postal_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
                'null'       => false,
            ],
            'shipping_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'default'    => 'reguler',
                'null'       => false,
            ],
            'subtotal' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
                'null'       => false,
            ],
            'shipping_cost' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
                'null'       => false,
            ],
            'total' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
                'null'       => false,
            ],
            'order_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'pending_payment',
                'null'       => false,
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'cancelled_reason' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_order', true);
        $this->forge->addUniqueKey('order_number');
        $this->forge->addKey('id_user');
        $this->forge->addKey('order_status');
        $this->forge->addForeignKey('id_user', 'users', 'id_user', 'CASCADE', 'RESTRICT', $isSqlite ? '' : 'fk_order_user');
        $this->forge->addForeignKey('id_address', 'addresses', 'id_address', 'CASCADE', 'SET NULL', $isSqlite ? '' : 'fk_order_address');
        $this->forge->createTable('orders', true);

        // 5. Tabel order_items (Snapshot Nama & Harga Produk - BR-004)
        $this->forge->addField([
            'id_order_item' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'id_product' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'product_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => false,
            ],
            'price' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
                'null'       => false,
            ],
            'quantity' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 1,
                'null'       => false,
            ],
            'subtotal' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
                'null'       => false,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_order_item', true);
        $this->forge->addKey('id_order');
        $this->forge->addForeignKey('id_order', 'orders', 'id_order', 'CASCADE', 'CASCADE', $isSqlite ? '' : 'fk_order_item_order');
        $this->forge->addForeignKey('id_product', 'products', 'id_product', 'CASCADE', 'SET NULL', $isSqlite ? '' : 'fk_order_item_product');
        $this->forge->createTable('order_items', true);

        // 6. Tabel payments (Terpisah dari status pesanan - BR-008)
        $this->forge->addField([
            'id_payment' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'method' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'default'    => 'transfer_bca',
                'null'       => false,
            ],
            'amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
                'null'       => false,
            ],
            'proof_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'payment_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'unpaid',
                'null'       => false,
            ],
            'rejection_note' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'verified_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'verified_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_payment', true);
        $this->forge->addUniqueKey('id_order');
        $this->forge->addKey('payment_status');
        $this->forge->addForeignKey('id_order', 'orders', 'id_order', 'CASCADE', 'CASCADE', $isSqlite ? '' : 'fk_payment_order');
        $this->forge->addForeignKey('verified_by', 'users', 'id_user', 'CASCADE', 'SET NULL', $isSqlite ? '' : 'fk_payment_verifier');
        $this->forge->createTable('payments', true);

        // 7. Tabel shipments (Pengiriman & Nomor Resi)
        $this->forge->addField([
            'id_shipment' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'courier' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'tracking_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'shipment_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'pending',
                'null'       => false,
            ],
            'shipped_at'   => ['type' => 'DATETIME', 'null' => true],
            'delivered_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_by'   => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_shipment', true);
        $this->forge->addUniqueKey('id_order');
        $this->forge->addForeignKey('id_order', 'orders', 'id_order', 'CASCADE', 'CASCADE', $isSqlite ? '' : 'fk_shipment_order');
        $this->forge->addForeignKey('updated_by', 'users', 'id_user', 'CASCADE', 'SET NULL', $isSqlite ? '' : 'fk_shipment_updater');
        $this->forge->createTable('shipments', true);

        // 8. Tabel order_status_logs (Audit Trail Transisi Status - BR-012)
        $this->forge->addField([
            'id_log' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'actor_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'actor_role' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'system',
                'null'       => false,
            ],
            'event_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'order',
                'null'       => false,
            ],
            'from_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'to_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => false,
            ],
            'note' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_log', true);
        $this->forge->addKey('id_order');
        $this->forge->addForeignKey('id_order', 'orders', 'id_order', 'CASCADE', 'CASCADE', $isSqlite ? '' : 'fk_log_order');
        $this->forge->addForeignKey('actor_id', 'users', 'id_user', 'CASCADE', 'SET NULL', $isSqlite ? '' : 'fk_log_actor');
        $this->forge->createTable('order_status_logs', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('order_status_logs', true);
        $this->forge->dropTable('shipments', true);
        $this->forge->dropTable('payments', true);
        $this->forge->dropTable('order_items', true);
        $this->forge->dropTable('orders', true);
        $this->forge->dropTable('cart_items', true);
        $this->forge->dropTable('carts', true);
        $this->forge->dropTable('addresses', true);
    }
}
