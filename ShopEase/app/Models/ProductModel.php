<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    public const LOW_STOCK_THRESHOLD = 5;

    protected $table         = 'products';
    protected $primaryKey    = 'id_product';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_category',
        'name',
        'slug',
        'description',
        'price',
        'original_price',
        'stock',
        'sold',
        'badge',
        'fallback_image',
        'status',
    ];
    protected $useTimestamps = true;

    /** @var array<string, string> */
    private static array $assetVersionCache = [];

    public static function formatRupiah(int|float|string $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    /**
     * Hasilkan URL aset statis dengan content-hash query (?v=...) agar browser
     * tidak pernah menyajikan foto/CSS lama dari cache setelah pembaruan.
     */
    public static function assetUrl(string $relativePath): string
    {
        $clean = ltrim($relativePath, '/');
        $url   = base_url($clean);

        if (! isset(self::$assetVersionCache[$clean])) {
            $fullPath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $clean);
            self::$assetVersionCache[$clean] = is_file($fullPath)
                ? substr((string) md5_file($fullPath), 0, 8)
                : '';
        }

        return self::$assetVersionCache[$clean] !== ''
            ? $url . '?v=' . self::$assetVersionCache[$clean]
            : $url;
    }

    /**
     * Ringkasan statistik produk untuk Dashboard Product & Inventory Management.
     *
     * @return array{
     *     total_products: int,
     *     available_products: int,
     *     unavailable_products: int,
     *     low_stock_products: int,
     *     out_of_stock_products: int
     * }
     */
    public function getDashboardStats(int $lowStockThreshold = self::LOW_STOCK_THRESHOLD): array
    {
        $builder = $this->db->table($this->table);

        return [
            'total_products'        => (int) $builder->countAllResults(true),
            'available_products'    => (int) $builder->where('status', 'tersedia')->countAllResults(true),
            'unavailable_products'  => (int) $builder->where('status', 'tidak_tersedia')->countAllResults(true),
            'low_stock_products'    => (int) $builder->where('stock >', 0)->where('stock <=', $lowStockThreshold)->countAllResults(true),
            'out_of_stock_products' => (int) $builder->where('stock', 0)->countAllResults(true),
        ];
    }

    /**
     * Daftar produk stok rendah/habis untuk pemantauan inventaris.
     *
     * @return list<array<string, mixed>>
     */
    public function getInventoryAlerts(int $lowStockThreshold = self::LOW_STOCK_THRESHOLD): array
    {
        return $this->select('products.*, categories.name AS category_name')
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.stock <=', $lowStockThreshold)
            ->orderBy('products.stock', 'ASC')
            ->orderBy('products.id_product', 'DESC')
            ->findAll();
    }

    /**
     * Query produk aktif untuk etalase publik (BR-002 / AC-04).
     */
    public function activeStorefrontQuery(string $keyword = '', string $categorySlug = '', string $sort = ''): self
    {
        $this->select('products.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.status', 'tersedia')
            ->where('categories.is_active', 1);

        if ($keyword !== '') {
            // PostgreSQL LIKE peka huruf besar/kecil; aktifkan ILIKE hanya pada driver Postgre
            // karena BaseBuilder CI4 memanggil escapeIdentifiers('table.col') saat insensitiveSearch = true.
            $insensitive = $this->db->DBDriver === 'Postgre';
            $this->groupStart()
                ->like('products.name', $keyword, 'both', null, $insensitive)
                ->orLike('products.description', $keyword, 'both', null, $insensitive)
                ->orLike('categories.name', $keyword, 'both', null, $insensitive)
                ->groupEnd();
        }

        if ($categorySlug !== '') {
            $this->where('categories.slug', $categorySlug);
        }

        match ($sort) {
            'termurah' => $this->orderBy('products.price', 'ASC'),
            'termahal' => $this->orderBy('products.price', 'DESC'),
            'terlaris' => $this->orderBy('products.sold', 'DESC'),
            default    => $this->orderBy('products.id_product', 'DESC'),
        };

        return $this;
    }

    /**
     * Ambil satu produk aktif berdasarkan slug (hanya kategori aktif + status tersedia).
     *
     * @return array<string, mixed>|null
     */
    public function findActiveBySlug(string $slug): ?array
    {
        $row = $this->select('products.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.slug', $slug)
            ->where('products.status', 'tersedia')
            ->where('categories.is_active', 1)
            ->first();

        if ($row === null) {
            return null;
        }

        $enriched = $this->enrichWithImages([$row]);

        return $enriched[0];
    }

    /**
     * Ambil produk terkait pada kategori yang sama.
     *
     * @return list<array<string, mixed>>
     */
    public function getRelatedActive(int $categoryId, int $excludeProductId, int $limit = 4): array
    {
        $rows = $this->select('products.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.status', 'tersedia')
            ->where('categories.is_active', 1)
            ->where('products.id_category', $categoryId)
            ->where('products.id_product !=', $excludeProductId)
            ->orderBy('products.sold', 'DESC')
            ->findAll($limit);

        return $this->enrichWithImages($rows);
    }

    /**
     * Lengkapi array produk dengan URL gambar utama (upload DB atau fallback SVG).
     *
     * @param list<array<string, mixed>> $products
     *
     * @return list<array<string, mixed>>
     */
    public function enrichWithImages(array $products): array
    {
        if ($products === []) {
            return [];
        }

        $ids        = array_map(static fn (array $p): int => (int) $p['id_product'], $products);
        $imageModel = new ProductImageModel($this->db);
        $primaryMap = $imageModel->getPrimaryMapForProducts($ids);

        foreach ($products as &$product) {
            $pid = (int) $product['id_product'];
            if (isset($primaryMap[$pid])) {
                $product['image'] = 'uploads/products/' . $primaryMap[$pid];
            } elseif (! empty($product['fallback_image'])) {
                $product['image'] = (string) $product['fallback_image'];
            } else {
                $product['image'] = 'assets/img/coza/product-01.jpg';
            }
            $product['rating'] = 4.8;
        }
        unset($product);

        return $products;
    }

    /**
     * Pengurangan stok atomik bersyarat untuk mencegah race-condition overselling (BR-009, BR-010).
     */
    public function decrementStockAtomically(int $productId, int $quantity): bool
    {
        if ($quantity < 1) {
            return false;
        }

        $this->db->table($this->table)
            ->set('stock', 'stock - ' . $quantity, false)
            ->set('sold', 'sold + ' . $quantity, false)
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->where('id_product', $productId)
            ->where('status', 'tersedia')
            ->where('stock >=', $quantity)
            ->update();

        return $this->db->affectedRows() === 1;
    }

    /**
     * Mengembalikan stok saat pesanan dibatalkan sebelum dibayar.
     */
    public function restoreStockAtomically(int $productId, int $quantity): void
    {
        if ($quantity < 1) {
            return;
        }

        $this->db->table($this->table)
            ->set('stock', 'stock + ' . $quantity, false)
            ->set('sold', 'CASE WHEN sold >= ' . $quantity . ' THEN sold - ' . $quantity . ' ELSE 0 END', false)
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->where('id_product', $productId)
            ->update();
    }
}
