<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class HomeController extends BaseController
{
    private ProductModel $productModel;
    private CategoryModel $categoryModel;
    private ProductImageModel $imageModel;

    public function __construct()
    {
        $this->productModel  = new ProductModel();
        $this->categoryModel = new CategoryModel();
        $this->imageModel    = new ProductImageModel();
    }

    /**
     * Landing page ShopEase terintegrasi langsung dengan database (PRD Section 10).
     */
    public function index(): string
    {
        $keyword      = trim((string) $this->request->getGet('q'));
        $categorySlug = trim((string) $this->request->getGet('kategori'));
        $categories   = $this->categoryModel->getActiveWithCounts();

        $featuredRaw = $this->productModel
            ->activeStorefrontQuery($keyword, $categorySlug, 'terlaris')
            ->findAll(8);
        $featuredProducts = $this->productModel->enrichWithImages($featuredRaw);

        $totalActiveItems = $this->productModel
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.status', 'tersedia')
            ->where('categories.is_active', 1)
            ->countAllResults();

        $data = array_merge(
            $this->baseViewData('ShopEase — Toko Online Modern & Terpercaya', 'beranda', $keyword),
            [
                'categories'       => $categories,
                'featuredProducts' => $featuredProducts,
                'selectedCategory' => $categorySlug,
                'spotlightProduct' => $featuredProducts[0] ?? null,
                'totalActiveItems' => $totalActiveItems,
                'valueProps'       => $this->getValuePropositions(),
                'orderSteps'       => $this->getOrderSteps(),
                'orderStatuses'    => $this->getOrderStatuses(),
            ]
        );

        return view('frontend/landing', $data);
    }

    /**
     * Katalog publik dengan pencarian, filter kategori, sorting, dan pagination (FR-008, FR-009, FR-020).
     */
    public function catalog(): string
    {
        $keyword      = trim((string) $this->request->getGet('q'));
        $categorySlug = trim((string) $this->request->getGet('kategori'));
        $sort         = trim((string) $this->request->getGet('sort'));

        return $this->renderCatalogPage($keyword, $categorySlug, $sort, null);
    }

    /**
     * Katalog disaring berdasarkan slug kategori aktif (404 jika nonaktif).
     */
    public function category(string $slug): string
    {
        $activeCategory = $this->categoryModel->findActiveBySlug($slug);
        if ($activeCategory === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        $keyword = trim((string) $this->request->getGet('q'));
        $sort    = trim((string) $this->request->getGet('sort'));

        return $this->renderCatalogPage($keyword, $slug, $sort, $activeCategory);
    }

    /**
     * Detail produk publik dengan galeri gambar & produk terkait (FR-010, BR-002).
     */
    public function detail(string $slug): string
    {
        $product = $this->productModel->findActiveBySlug($slug);
        if ($product === null) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan atau nonaktif.');
        }

        $gallery = $this->imageModel->getByProduct((int) $product['id_product']);
        $related = $this->productModel->getRelatedActive(
            (int) $product['id_category'],
            (int) $product['id_product'],
            4
        );

        $data = array_merge(
            $this->baseViewData($product['name'] . ' — ShopEase', 'katalog'),
            [
                'product'         => $product,
                'gallery'         => $gallery,
                'relatedProducts' => $related,
            ]
        );

        return view('frontend/product_detail', $data);
    }

    /**
     * @param array<string, mixed>|null $activeCategory
     */
    private function renderCatalogPage(
        string $keyword,
        string $categorySlug,
        string $sort,
        ?array $activeCategory
    ): string {
        $categories  = $this->categoryModel->getActiveWithCounts();
        $productsRaw = $this->productModel
            ->activeStorefrontQuery($keyword, $categorySlug, $sort)
            ->paginate(8, 'catalog');
        $products = $this->productModel->enrichWithImages($productsRaw);
        $pager    = $this->productModel->pager;

        $title = $activeCategory !== null
            ? $activeCategory['name'] . ' — Katalog ShopEase'
            : 'Katalog Produk — ShopEase';

        $data = array_merge(
            $this->baseViewData($title, 'katalog', $keyword),
            [
                'categories'       => $categories,
                'products'         => $products,
                'pager'            => $pager,
                'selectedCategory' => $categorySlug,
                'activeCategory'   => $activeCategory,
                'sort'             => $sort,
            ]
        );

        return view('frontend/catalog', $data);
    }

    /**
     * @return list<array<string, string>>
     */
    private function getValuePropositions(): array
    {
        return [
            [
                'icon'        => 'catalog',
                'title'       => 'Katalog & Stok Real-Time',
                'description' => 'Produk aktif dan ketersediaan stok terhubung langsung ke database secara transparan.',
            ],
            [
                'icon'        => 'shield',
                'title'       => 'Checkout Tervalidasi Server',
                'description' => 'Harga snapshot dan total pesanan dihitung ulang di server dengan transaksi atomik.',
            ],
            [
                'icon'        => 'receipt',
                'title'       => 'Verifikasi Pembayaran Aman',
                'description' => 'Bukti transfer disimpan di penyimpanan privat terotorisasi dan diverifikasi admin.',
            ],
            [
                'icon'        => 'truck',
                'title'       => 'Pelacakan Kurir & Resi',
                'description' => 'Pantau progres pesanan dari pengemasan operator, nomor resi, hingga tiba di tujuan.',
            ],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function getOrderSteps(): array
    {
        return [
            [
                'step'        => '01',
                'title'       => 'Jelajahi Katalog',
                'description' => 'Cari produk aktif atau saring kategori pilihan dengan urutan harga dan popularitas.',
            ],
            [
                'step'        => '02',
                'title'       => 'Kelola Keranjang',
                'description' => 'Tambahkan produk, atur kuantitas sesuai stok, dan nikmati gratis ongkir reguler ≥ Rp 500rb.',
            ],
            [
                'step'        => '03',
                'title'       => 'Checkout & Bayar',
                'description' => 'Pilih alamat pengiriman, buat pesanan transaksional, dan unggah bukti pembayaran.',
            ],
            [
                'step'        => '04',
                'title'       => 'Lacak Hingga Selesai',
                'description' => 'Ikuti verifikasi admin, resi pengiriman operator, dan konfirmasi penerimaan barang.',
            ],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function getOrderStatuses(): array
    {
        return [
            ['code' => 'pending_payment', 'label' => 'Menunggu Bayar'],
            ['code' => 'waiting_verification', 'label' => 'Verifikasi'],
            ['code' => 'processing', 'label' => 'Diproses'],
            ['code' => 'shipped', 'label' => 'Dikirim'],
            ['code' => 'completed', 'label' => 'Selesai'],
        ];
    }
}
