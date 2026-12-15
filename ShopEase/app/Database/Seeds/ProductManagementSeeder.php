<?php

namespace App\Database\Seeds;

use App\Models\CategoryModel;
use App\Models\ProductModel;
use CodeIgniter\Database\Seeder;

class ProductManagementSeeder extends Seeder
{
    public function run(): void
    {
        $categoryModel = new CategoryModel($this->db);
        $productModel  = new ProductModel($this->db);

        $categories = [
            [
                'name'        => 'Elektronik',
                'slug'        => 'elektronik',
                'description' => 'Audio, periferal kerja, dan perangkat pintar pilihan.',
                'icon'        => 'cpu',
                'is_active'   => 1,
            ],
            [
                'name'        => 'Fashion',
                'slug'        => 'fashion',
                'description' => 'Tas, sepatu, dan perlengkapan gaya hidup modern.',
                'icon'        => 'shirt',
                'is_active'   => 1,
            ],
            [
                'name'        => 'Rumah & Kantor',
                'slug'        => 'rumah-kantor',
                'description' => 'Pencahayaan meja, botol minum, dan dekorasi ruang kerja.',
                'icon'        => 'home',
                'is_active'   => 1,
            ],
            [
                'name'        => 'Olahraga & Kesehatan',
                'slug'        => 'olahraga',
                'description' => 'Perlengkapan kebugaran, perawatan diri, dan aktivitas harian.',
                'icon'        => 'heart',
                'is_active'   => 1,
            ],
            [
                'name'        => 'Kuliner & Kopi',
                'slug'        => 'kuliner-kopi',
                'description' => 'Biji kopi nusantara dan sajian rumahan berkualitas.',
                'icon'        => 'cup',
                'is_active'   => 1,
            ],
            [
                'name'        => 'Arsip Promo (Nonaktif)',
                'slug'        => 'arsip-promo',
                'description' => 'Kategori arsip nonaktif untuk pengujian visibilitas katalog.',
                'icon'        => 'tag',
                'is_active'   => 0,
            ],
        ];

        $categoryIds = [];
        foreach ($categories as $category) {
            $existing = $categoryModel->where('slug', $category['slug'])->first();
            if ($existing !== null) {
                $categoryIds[$category['slug']] = (int) $existing['id_category'];
                continue;
            }

            $categoryIds[$category['slug']] = (int) $categoryModel->insert($category, true);
        }

        $products = [
            [
                'category_slug'  => 'elektronik',
                'name'           => 'Headphone Bluetooth Pro ANC',
                'slug'           => 'headphone-bluetooth-pro-anc',
                'description'    => 'Headphone nirkabel dengan Active Noise Cancelling, baterai 40 jam, dan pengisian cepat USB-C.',
                'price'          => 350000.00,
                'original_price' => 450000.00,
                'stock'          => 18,
                'sold'           => 124,
                'badge'          => 'Terlaris',
                'fallback_image' => 'assets/img/coza/product-09.jpg',
                'status'         => 'tersedia',
            ],
            [
                'category_slug'  => 'fashion',
                'name'           => 'Tas Ransel Laptop Urban 22L',
                'slug'           => 'tas-ransel-laptop-urban',
                'description'    => 'Ransel anti-air berbahan kanvas balistik dengan kompartemen laptop 16 inci dan slot botol.',
                'price'          => 299000.00,
                'original_price' => 360000.00,
                'stock'          => 15,
                'sold'           => 96,
                'badge'          => 'Unggulan',
                'fallback_image' => 'assets/img/coza/product-03.jpg',
                'status'         => 'tersedia',
            ],
            [
                'category_slug'  => 'elektronik',
                'name'           => 'Keyboard Mekanikal Compact 75%',
                'slug'           => 'keyboard-mekanikal-compact',
                'description'    => 'Keyboard hot-swappable dengan switch tactile senyap, keycap PBT, dan koneksi dual-mode.',
                'price'          => 589000.00,
                'original_price' => 699000.00,
                'stock'          => 12,
                'sold'           => 78,
                'badge'          => 'Hemat 15%',
                'fallback_image' => 'assets/img/coza/product-08.jpg',
                'status'         => 'tersedia',
            ],
            [
                'category_slug'  => 'elektronik',
                'name'           => 'Smartwatch Fitness GPS Series 4',
                'slug'           => 'smartwatch-fitness-gps',
                'description'    => 'Jam tangan pintar tahan air 5ATM dengan sensor detak jantung, SpO2, dan GPS bawaan.',
                'price'          => 749000.00,
                'original_price' => 899000.00,
                'stock'          => 4,
                'sold'           => 61,
                'badge'          => 'Stok Terbatas',
                'fallback_image' => 'assets/img/coza/product-06.jpg',
                'status'         => 'tersedia',
            ],
            [
                'category_slug'  => 'rumah-kantor',
                'name'           => 'Lampu Meja LED Minimalis Touch',
                'slug'           => 'lampu-meja-led-minimalis',
                'description'    => 'Lampu belajar & kerja 3 mode warna ramah mata dengan pengaturan kecerahan sentuh.',
                'price'          => 185000.00,
                'original_price' => 230000.00,
                'stock'          => 25,
                'sold'           => 142,
                'badge'          => 'Favorit',
                'fallback_image' => 'assets/img/coza/product-01.jpg',
                'status'         => 'tersedia',
            ],
            [
                'category_slug'  => 'rumah-kantor',
                'name'           => 'Tumbler Stainless Vacuum 600ml',
                'slug'           => 'tumbler-stainless-vacuum',
                'description'    => 'Menjaga suhu minuman dingin hingga 24 jam dan panas hingga 12 jam, bebas BPA.',
                'price'          => 149000.00,
                'original_price' => 179000.00,
                'stock'          => 3,
                'sold'           => 110,
                'badge'          => 'Stok Rendah',
                'fallback_image' => 'assets/img/coza/product-02.jpg',
                'status'         => 'tersedia',
            ],
            [
                'category_slug'  => 'olahraga',
                'name'           => 'Paket Skincare Hidrasi Harian',
                'slug'           => 'paket-skincare-hidrasi',
                'description'    => 'Rangkaian pembersih lembut, toner, dan pelembap berbahan niacinamide & ceramide.',
                'price'          => 215000.00,
                'original_price' => 265000.00,
                'stock'          => 20,
                'sold'           => 88,
                'badge'          => 'Baru',
                'fallback_image' => 'assets/img/coza/product-05.jpg',
                'status'         => 'tersedia',
            ],
            [
                'category_slug'  => 'kuliner-kopi',
                'name'           => 'Kopi Arabika Gayo Roast 250g',
                'slug'           => 'kopi-arabika-gayo-roast',
                'description'    => 'Biji kopi single-origin Aceh Gayo medium roast dengan aroma floral dan cokelat lembut.',
                'price'          => 95000.00,
                'original_price' => 115000.00,
                'stock'          => 35,
                'sold'           => 203,
                'badge'          => 'Pilihan',
                'fallback_image' => 'assets/img/coza/product-07.jpg',
                'status'         => 'tersedia',
            ],
            [
                'category_slug'  => 'elektronik',
                'name'           => 'Speaker Bluetooth Arsip (Nonaktif)',
                'slug'           => 'speaker-bluetooth-nonaktif',
                'description'    => 'Produk berstatus tidak tersedia untuk memverifikasi aturan BR-002 & AC-04.',
                'price'          => 275000.00,
                'original_price' => null,
                'stock'          => 0,
                'sold'           => 12,
                'badge'          => null,
                'fallback_image' => 'assets/img/coza/product-09.jpg',
                'status'         => 'tidak_tersedia',
            ],
        ];

        foreach ($products as $product) {
            if ($productModel->where('slug', $product['slug'])->first() !== null) {
                continue;
            }

            $productModel->insert([
                'id_category'    => $categoryIds[$product['category_slug']],
                'name'           => $product['name'],
                'slug'           => $product['slug'],
                'description'    => $product['description'],
                'price'          => $product['price'],
                'original_price' => $product['original_price'],
                'stock'          => $product['stock'],
                'sold'           => $product['sold'],
                'badge'          => $product['badge'],
                'fallback_image' => $product['fallback_image'],
                'status'         => $product['status'],
            ]);
        }
    }
}
