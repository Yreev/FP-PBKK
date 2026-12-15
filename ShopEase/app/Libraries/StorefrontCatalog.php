<?php

namespace App\Libraries;

/**
 * Provides structured storefront catalog data aligned with the ShopEase PRD
 * (categories, active products, IDR pricing, stock rules, and order flow metadata).
 */
class StorefrontCatalog
{
    /**
     * Format numeric amount into Indonesian Rupiah (IDR).
     */
    public static function formatRupiah(int|float $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    /**
     * All defined categories (includes an inactive sample to verify BR-002 filtering).
     *
     * @return list<array<string, mixed>>
     */
    public static function getAllCategories(): array
    {
        return [
            [
                'id'          => 1,
                'name'        => 'Elektronik & Gadget',
                'slug'        => 'elektronik-gadget',
                'description' => 'Perangkat audio, aksesori kerja, dan perlengkapan digital harian.',
                'icon'        => 'laptop',
                'accent'      => '#0f766e',
                'is_active'   => true,
            ],
            [
                'id'          => 2,
                'name'        => 'Fashion & Aksesoris',
                'slug'        => 'fashion-aksesoris',
                'description' => 'Tas kasual, jam tangan, dan pelengkap gaya minimalis.',
                'icon'        => 'bag',
                'accent'      => '#b45309',
                'is_active'   => true,
            ],
            [
                'id'          => 3,
                'name'        => 'Rumah Tangga',
                'slug'        => 'rumah-tangga',
                'description' => 'Peralatan dapur, pencahayaan meja, dan organizer rumah.',
                'icon'        => 'home',
                'accent'      => '#1d4ed8',
                'is_active'   => true,
            ],
            [
                'id'          => 4,
                'name'        => 'Kesehatan & Kecantikan',
                'slug'        => 'kesehatan-kecantikan',
                'description' => 'Perawatan kulit harian dan perlengkapan kebugaran pribadi.',
                'icon'        => 'heart',
                'accent'      => '#be123c',
                'is_active'   => true,
            ],
            [
                'id'          => 5,
                'name'        => 'Olahraga & Hobi',
                'slug'        => 'olahraga-hobi',
                'description' => 'Perlengkapan latihan ringan, botol minum, dan perlengkapan luar ruang.',
                'icon'        => 'trophy',
                'accent'      => '#047857',
                'is_active'   => true,
            ],
            [
                'id'          => 6,
                'name'        => 'Makanan & Minuman',
                'slug'        => 'makanan-minuman',
                'description' => 'Kopi pilihan Nusantara, teh artisan, dan camilan sehat.',
                'icon'        => 'cup',
                'accent'      => '#9a3412',
                'is_active'   => true,
            ],
            [
                'id'          => 7,
                'name'        => 'Arsip Musiman',
                'slug'        => 'arsip-musiman',
                'description' => 'Kategori nonaktif untuk pengujian filter katalog.',
                'icon'        => 'archive',
                'accent'      => '#64748b',
                'is_active'   => false,
            ],
        ];
    }

    /**
     * Active categories enriched with active product counts.
     *
     * @return list<array<string, mixed>>
     */
    public static function getActiveCategoriesWithCounts(): array
    {
        $counts = [];
        foreach (self::getActiveProducts() as $product) {
            $slug          = $product['category_slug'];
            $counts[$slug] = ($counts[$slug] ?? 0) + 1;
        }

        $active = [];
        foreach (self::getAllCategories() as $category) {
            if (! $category['is_active']) {
                continue;
            }
            $category['product_count'] = $counts[$category['slug']] ?? 0;
            $active[]                  = $category;
        }

        return $active;
    }

    /**
     * Find an active category by its slug.
     *
     * @return array<string, mixed>|null
     */
    public static function findCategoryBySlug(string $slug): ?array
    {
        foreach (self::getActiveCategoriesWithCounts() as $category) {
            if ($category['slug'] === $slug) {
                return $category;
            }
        }

        return null;
    }

    /**
     * Complete product list (inactive products are filtered out before public display per BR-002).
     *
     * @return list<array<string, mixed>>
     */
    public static function getAllProducts(): array
    {
        return [
            [
                'id'             => 101,
                'category_id'    => 1,
                'category_name'  => 'Elektronik & Gadget',
                'category_slug'  => 'elektronik-gadget',
                'name'           => 'Headphone Nirkabel SoundPure S2',
                'slug'           => 'headphone-nirkabel-soundpure-s2',
                'description'    => 'Headphone Bluetooth 5.3 dengan peredam bising aktif, bantalan empuk, dan daya tahan baterai hingga 32 jam untuk kerja maupun belajar.',
                'price'          => 485000,
                'original_price' => 590000,
                'stock'          => 18,
                'image'          => 'assets/img/products/headphone.svg',
                'status'         => 'active',
                'is_featured'    => true,
                'badge'          => 'Terlaris',
                'rating'         => 4.9,
                'sold'           => 214,
            ],
            [
                'id'             => 102,
                'category_id'    => 1,
                'category_name'  => 'Elektronik & Gadget',
                'category_slug'  => 'elektronik-gadget',
                'name'           => 'Keyboard Mekanikal Ringkas K68',
                'slug'           => 'keyboard-mekanikal-ringkas-k68',
                'description'    => 'Keyboard layout 65% dengan switch senyap, keycaps PBT ganda, dan koneksi USB-C yang nyaman untuk produktivitas harian.',
                'price'          => 625000,
                'original_price' => 720000,
                'stock'          => 11,
                'image'          => 'assets/img/products/keyboard.svg',
                'status'         => 'active',
                'is_featured'    => true,
                'badge'          => 'Hemat 13%',
                'rating'         => 4.8,
                'sold'           => 146,
            ],
            [
                'id'             => 103,
                'category_id'    => 2,
                'category_name'  => 'Fashion & Aksesoris',
                'category_slug'  => 'fashion-aksesoris',
                'name'           => 'Ransel Laptop Kanvas Metro 15"',
                'slug'           => 'ransel-laptop-kanvas-metro-15',
                'description'    => 'Tas ransel anti-cipratan air dengan kompartemen laptop berlapis busa, saku botol samping, dan desain minimalis modern.',
                'price'          => 319000,
                'original_price' => 380000,
                'stock'          => 24,
                'image'          => 'assets/img/products/backpack.svg',
                'status'         => 'active',
                'is_featured'    => true,
                'badge'          => 'Baru',
                'rating'         => 4.9,
                'sold'           => 189,
            ],
            [
                'id'             => 104,
                'category_id'    => 2,
                'category_name'  => 'Fashion & Aksesoris',
                'category_slug'  => 'fashion-aksesoris',
                'name'           => 'Jam Tangan Analog Klasik Chrono',
                'slug'           => 'jam-tangan-analog-klasik-chrono',
                'description'    => 'Jam tangan dengan strap kulit sintetis premium, kaca mineral tahan gores, dan ketahanan air 3 ATM untuk aktivitas sehari-hari.',
                'price'          => 410000,
                'original_price' => 475000,
                'stock'          => 7,
                'image'          => 'assets/img/products/watch.svg',
                'status'         => 'active',
                'is_featured'    => true,
                'badge'          => 'Stok Terbatas',
                'rating'         => 4.7,
                'sold'           => 93,
            ],
            [
                'id'             => 105,
                'category_id'    => 3,
                'category_name'  => 'Rumah Tangga',
                'category_slug'  => 'rumah-tangga',
                'name'           => 'Lampu Meja LED Minimalis Nordik',
                'slug'           => 'lampu-meja-led-minimalis-nordik',
                'description'    => 'Lampu meja belajar dan kerja dengan 3 mode suhu warna sentuh, leher fleksibel, dan pencahayaan ramah mata tanpa kedip.',
                'price'          => 189000,
                'original_price' => 235000,
                'stock'          => 32,
                'image'          => 'assets/img/products/lamp.svg',
                'status'         => 'active',
                'is_featured'    => true,
                'badge'          => 'Pilihan Editor',
                'rating'         => 4.8,
                'sold'           => 267,
            ],
            [
                'id'             => 106,
                'category_id'    => 4,
                'category_name'  => 'Kesehatan & Kecantikan',
                'category_slug'  => 'kesehatan-kecantikan',
                'name'           => 'Paket Skincare Harian HydraCare',
                'slug'           => 'paket-skincare-harian-hydracare',
                'description'    => 'Rangkaian pembersih wajah lembut, toner hidrasi, dan pelembap ringan bebas alkohol untuk menjaga kelembapan kulit.',
                'price'          => 245000,
                'original_price' => 295000,
                'stock'          => 15,
                'image'          => 'assets/img/products/skincare.svg',
                'status'         => 'active',
                'is_featured'    => true,
                'badge'          => 'Promo',
                'rating'         => 4.9,
                'sold'           => 312,
            ],
            [
                'id'             => 107,
                'category_id'    => 5,
                'category_name'  => 'Olahraga & Hobi',
                'category_slug'  => 'olahraga-hobi',
                'name'           => 'Tumbler Stainless Termos 750ml',
                'slug'           => 'tumbler-stainless-termos-750ml',
                'description'    => 'Botol minum dinding ganda berbahan stainless steel 304 yang menjaga suhu dingin hingga 18 jam dan panas hingga 12 jam.',
                'price'          => 149000,
                'original_price' => 179000,
                'stock'          => 40,
                'image'          => 'assets/img/products/tumbler.svg',
                'status'         => 'active',
                'is_featured'    => true,
                'badge'          => 'Terlaris',
                'rating'         => 4.8,
                'sold'           => 405,
            ],
            [
                'id'             => 108,
                'category_id'    => 6,
                'category_name'  => 'Makanan & Minuman',
                'category_slug'  => 'makanan-minuman',
                'name'           => 'Biji Kopi Arabika Gayo Pilihan 250g',
                'slug'           => 'biji-kopi-arabika-gayo-pilihan-250g',
                'description'    => 'Kopi Arabika dataran tinggi Aceh Gayo tingkat sangrai medium dengan aroma cokelat hitam, karamel, dan keasaman seimbang.',
                'price'          => 98000,
                'original_price' => 115000,
                'stock'          => 28,
                'image'          => 'assets/img/products/coffee.svg',
                'status'         => 'active',
                'is_featured'    => true,
                'badge'          => 'Segar',
                'rating'         => 4.9,
                'sold'           => 178,
            ],
            [
                'id'             => 109,
                'category_id'    => 3,
                'category_name'  => 'Rumah Tangga',
                'category_slug'  => 'rumah-tangga',
                'name'           => 'Dispenser Sabun Otomatis (Nonaktif)',
                'slug'           => 'dispenser-sabun-otomatis-nonaktif',
                'description'    => 'Produk berstatus nonaktif sesuai BR-002 dan tidak boleh tampil di halaman katalog publik.',
                'price'          => 165000,
                'original_price' => 195000,
                'stock'          => 0,
                'image'          => 'assets/img/products/lamp.svg',
                'status'         => 'inactive',
                'is_featured'    => false,
                'badge'          => 'Nonaktif',
                'rating'         => 4.5,
                'sold'           => 12,
            ],
        ];
    }

    /**
     * Only active products may be shown on public storefront pages (PRD BR-002).
     *
     * @return list<array<string, mixed>>
     */
    public static function getActiveProducts(): array
    {
        return array_values(array_filter(
            self::getAllProducts(),
            static fn (array $product): bool => $product['status'] === 'active'
        ));
    }

    /**
     * Active featured products for the landing page.
     *
     * @return list<array<string, mixed>>
     */
    public static function getFeaturedProducts(int $limit = 8): array
    {
        $featured = array_values(array_filter(
            self::getActiveProducts(),
            static fn (array $product): bool => ! empty($product['is_featured'])
        ));

        return array_slice($featured, 0, $limit);
    }

    /**
     * Filter and sort active products for catalog and search queries (PRD FR-008, FR-009).
     *
     * @return list<array<string, mixed>>
     */
    public static function filterProducts(?string $keyword = null, ?string $categorySlug = null, ?string $sort = null): array
    {
        $products = self::getActiveProducts();

        if ($categorySlug !== null && $categorySlug !== '') {
            $products = array_values(array_filter(
                $products,
                static fn (array $product): bool => $product['category_slug'] === $categorySlug
            ));
        }

        $needle = trim((string) $keyword);
        if ($needle !== '') {
            $lowerNeedle = mb_strtolower($needle);
            $products    = array_values(array_filter(
                $products,
                static function (array $product) use ($lowerNeedle): bool {
                    $haystack = mb_strtolower(
                        $product['name'] . ' ' . $product['description'] . ' ' . $product['category_name']
                    );

                    return str_contains($haystack, $lowerNeedle);
                }
            ));
        }

        usort($products, static function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'termurah' => $a['price'] <=> $b['price'],
                'termahal' => $b['price'] <=> $a['price'],
                'terlaris' => $b['sold'] <=> $a['sold'],
                default    => $a['id'] <=> $b['id'],
            };
        });

        return $products;
    }

    /**
     * Find a single active product by slug.
     *
     * @return array<string, mixed>|null
     */
    public static function findActiveProductBySlug(string $slug): ?array
    {
        foreach (self::getActiveProducts() as $product) {
            if ($product['slug'] === $slug) {
                return $product;
            }
        }

        return null;
    }

    /**
     * Get active products related to a given product.
     *
     * @param array<string, mixed> $currentProduct
     *
     * @return list<array<string, mixed>>
     */
    public static function getRelatedProducts(array $currentProduct, int $limit = 4): array
    {
        $sameCategory = [];
        $others       = [];

        foreach (self::getActiveProducts() as $product) {
            if ($product['slug'] === $currentProduct['slug']) {
                continue;
            }

            if ($product['category_slug'] === $currentProduct['category_slug']) {
                $sameCategory[] = $product;
            } else {
                $others[] = $product;
            }
        }

        return array_slice(array_merge($sameCategory, $others), 0, $limit);
    }
}
