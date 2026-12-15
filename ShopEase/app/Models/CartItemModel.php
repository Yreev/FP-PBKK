<?php

namespace App\Models;

use CodeIgniter\Model;

class CartItemModel extends Model
{
    protected $table         = 'cart_items';
    protected $primaryKey    = 'id_cart_item';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_cart', 'id_product', 'quantity'];
    protected $useTimestamps = true;

    /**
     * Ambil item keranjang beserta detail produk terbaru dari database.
     *
     * @return list<array<string, mixed>>
     */
    public function getDetailedItems(int $cartId): array
    {
        $rows = $this->select('cart_items.id_cart_item, cart_items.id_product, cart_items.quantity, products.name, products.slug, products.price, products.stock, products.status, products.fallback_image, categories.name AS category_name, categories.is_active AS category_active')
            ->join('products', 'products.id_product = cart_items.id_product')
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('cart_items.id_cart', $cartId)
            ->orderBy('cart_items.id_cart_item', 'ASC')
            ->findAll();

        if ($rows === []) {
            return [];
        }

        $productModel = new ProductModel($this->db);
        $enriched     = $productModel->enrichWithImages($rows);

        $items = [];
        foreach ($enriched as $row) {
            $qty          = (int) $row['quantity'];
            $price        = (float) $row['price'];
            $lineSubtotal = round($price * $qty, 2);

            $items[] = [
                'id_cart_item'    => (int) $row['id_cart_item'],
                'id_product'      => (int) $row['id_product'],
                'quantity'        => $qty,
                'line_subtotal'   => $lineSubtotal,
                'is_available'    => $row['status'] === 'tersedia' && (int) $row['category_active'] === 1 && (int) $row['stock'] >= $qty,
                'product'         => $row,
            ];
        }

        return $items;
    }

    public function getTotalQuantity(int $cartId): int
    {
        $row = $this->selectSum('quantity')
            ->where('id_cart', $cartId)
            ->first();

        return (int) ($row['quantity'] ?? 0);
    }
}
