<?php

namespace App\Libraries;

use App\Models\CartItemModel;
use App\Models\CartModel;
use App\Models\ProductModel;

/**
 * Mengelola keranjang belanja secara terpadu:
 * - Pengguna tamu: disimpan di session (`shopease_cart` => [slug => qty])
 * - Pengguna terautentikasi: disimpan persisten di tabel `carts` & `cart_items`
 * - Saat login: item session otomatis digabung ke keranjang DB
 */
class CartService
{
    private CartModel $cartModel;
    private CartItemModel $cartItemModel;
    private ProductModel $productModel;

    public function __construct()
    {
        $this->cartModel     = new CartModel();
        $this->cartItemModel = new CartItemModel();
        $this->productModel  = new ProductModel();
    }

    /**
     * Gabungkan item keranjang tamu di session ke tabel carts/cart_items saat login.
     */
    public function mergeSessionCartToUser(int $userId): void
    {
        $sessionCart = session()->get('shopease_cart');
        if (! is_array($sessionCart) || $sessionCart === []) {
            return;
        }

        $cart = $this->cartModel->getOrCreateForUser($userId);

        foreach ($sessionCart as $slug => $quantity) {
            $product = $this->productModel->findActiveBySlug((string) $slug);
            if ($product === null || (int) $product['stock'] < 1) {
                continue;
            }

            $qty = max(1, (int) $quantity);
            $this->upsertDbItem((int) $cart['id_cart'], (int) $product['id_product'], $qty, (int) $product['stock'], true);
        }

        session()->remove('shopease_cart');
    }

    /**
     * Hitung total kuantitas item pada keranjang aktif (untuk badge navbar).
     */
    public function getCount(?int $userId): int
    {
        if ($userId !== null && $userId > 0) {
            $cart = $this->cartModel->where('id_user', $userId)->first();
            if ($cart === null) {
                return 0;
            }

            return $this->cartItemModel->getTotalQuantity((int) $cart['id_cart']);
        }

        $sessionCart = session()->get('shopease_cart');

        return is_array($sessionCart) ? array_sum($sessionCart) : 0;
    }

    /**
     * Ambil seluruh item keranjang beserta subtotal yang dihitung ulang di server (BR-005).
     *
     * @return array{items: list<array<string, mixed>>, subtotal: float, has_unavailable: bool}
     */
    public function getCartSummary(?int $userId): array
    {
        if ($userId !== null && $userId > 0) {
            $cart  = $this->cartModel->getOrCreateForUser($userId);
            $items = $this->cartItemModel->getDetailedItems((int) $cart['id_cart']);

            $subtotal       = 0.0;
            $hasUnavailable = false;
            foreach ($items as $item) {
                $subtotal += (float) $item['line_subtotal'];
                if (! $item['is_available']) {
                    $hasUnavailable = true;
                }
            }

            return [
                'items'           => $items,
                'subtotal'        => round($subtotal, 2),
                'has_unavailable' => $hasUnavailable,
            ];
        }

        $sessionCart = session()->get('shopease_cart');
        if (! is_array($sessionCart) || $sessionCart === []) {
            return ['items' => [], 'subtotal' => 0.0, 'has_unavailable' => false];
        }

        $items          = [];
        $subtotal       = 0.0;
        $hasUnavailable = false;

        foreach ($sessionCart as $slug => $quantity) {
            $product = $this->productModel->findActiveBySlug((string) $slug);
            if ($product === null) {
                continue;
            }

            $qty          = max(1, (int) $quantity);
            $lineSubtotal = round((float) $product['price'] * $qty, 2);
            $subtotal    += $lineSubtotal;
            $available    = (int) $product['stock'] >= $qty;
            if (! $available) {
                $hasUnavailable = true;
            }

            $items[] = [
                'id_cart_item'  => 0,
                'id_product'    => (int) $product['id_product'],
                'quantity'      => $qty,
                'line_subtotal' => $lineSubtotal,
                'is_available'  => $available,
                'product'       => $product,
            ];
        }

        return [
            'items'           => $items,
            'subtotal'        => round($subtotal, 2),
            'has_unavailable' => $hasUnavailable,
        ];
    }

    /**
     * Tambahkan produk aktif ke keranjang sambil menegakkan batas stok (BR-002, BR-003).
     *
     * @return array{ok: bool, message: string}
     */
    public function addItem(?int $userId, string $slug, int $quantity): array
    {
        $product = $this->productModel->findActiveBySlug($slug);
        if ($product === null) {
            return ['ok' => false, 'message' => 'Produk tidak tersedia atau berstatus nonaktif.'];
        }

        $stock = (int) $product['stock'];
        if ($quantity < 1 || $quantity > $stock) {
            return [
                'ok'      => false,
                'message' => 'Kuantitas minimal 1 dan tidak boleh melebihi stok tersedia (' . $stock . ').',
            ];
        }

        if ($userId !== null && $userId > 0) {
            $cart = $this->cartModel->getOrCreateForUser($userId);
            $this->upsertDbItem((int) $cart['id_cart'], (int) $product['id_product'], $quantity, $stock, true);
        } else {
            $sessionCart        = session()->get('shopease_cart');
            $sessionCart        = is_array($sessionCart) ? $sessionCart : [];
            $nextQty            = ((int) ($sessionCart[$slug] ?? 0)) + $quantity;
            $sessionCart[$slug] = min($nextQty, $stock);
            session()->set('shopease_cart', $sessionCart);
        }

        return ['ok' => true, 'message' => $product['name'] . ' berhasil ditambahkan ke keranjang.'];
    }

    /**
     * Ubah kuantitas item di keranjang (AC-06, BR-003).
     *
     * @return array{ok: bool, message: string}
     */
    public function updateQuantity(?int $userId, string $slug, int $quantity): array
    {
        $product = $this->productModel->findActiveBySlug($slug);
        if ($product === null) {
            return ['ok' => false, 'message' => 'Produk tidak tersedia atau berstatus nonaktif.'];
        }

        $stock = (int) $product['stock'];
        if ($quantity < 1 || $quantity > $stock) {
            return [
                'ok'      => false,
                'message' => 'Kuantitas harus antara 1 hingga ' . $stock . ' sesuai stok tersedia.',
            ];
        }

        if ($userId !== null && $userId > 0) {
            $cart = $this->cartModel->getOrCreateForUser($userId);
            $this->upsertDbItem((int) $cart['id_cart'], (int) $product['id_product'], $quantity, $stock, false);
        } else {
            $sessionCart = session()->get('shopease_cart');
            $sessionCart = is_array($sessionCart) ? $sessionCart : [];
            if (isset($sessionCart[$slug])) {
                $sessionCart[$slug] = $quantity;
                session()->set('shopease_cart', $sessionCart);
            }
        }

        return ['ok' => true, 'message' => 'Kuantitas ' . $product['name'] . ' diperbarui menjadi ' . $quantity . '.'];
    }

    public function removeItem(?int $userId, string $slug): void
    {
        if ($userId !== null && $userId > 0) {
            $cart    = $this->cartModel->where('id_user', $userId)->first();
            $product = $this->productModel->where('slug', $slug)->first();
            if ($cart !== null && $product !== null) {
                $this->cartItemModel
                    ->where('id_cart', (int) $cart['id_cart'])
                    ->where('id_product', (int) $product['id_product'])
                    ->delete();
            }

            return;
        }

        $sessionCart = session()->get('shopease_cart');
        if (is_array($sessionCart) && isset($sessionCart[$slug])) {
            unset($sessionCart[$slug]);
            session()->set('shopease_cart', $sessionCart);
        }
    }

    public function clearCart(?int $userId): void
    {
        if ($userId !== null && $userId > 0) {
            $cart = $this->cartModel->where('id_user', $userId)->first();
            if ($cart !== null) {
                $this->cartItemModel->where('id_cart', (int) $cart['id_cart'])->delete();
            }
        }

        session()->remove('shopease_cart');
    }

    private function upsertDbItem(int $cartId, int $productId, int $quantity, int $maxStock, bool $increment): void
    {
        $existing = $this->cartItemModel
            ->where('id_cart', $cartId)
            ->where('id_product', $productId)
            ->first();

        if ($existing !== null) {
            $nextQty = $increment ? ((int) $existing['quantity'] + $quantity) : $quantity;
            $this->cartItemModel->update((int) $existing['id_cart_item'], [
                'quantity' => max(1, min($nextQty, $maxStock)),
            ]);

            return;
        }

        $this->cartItemModel->insert([
            'id_cart'    => $cartId,
            'id_product' => $productId,
            'quantity'   => max(1, min($quantity, $maxStock)),
        ]);
    }
}
