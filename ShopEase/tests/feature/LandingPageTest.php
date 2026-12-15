<?php

use App\Database\Seeds\ProductManagementSeeder;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class LandingPageTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = ProductManagementSeeder::class;

    public function testLandingPageRendersAllPrdSectionsAndHidesInactiveItems(): void
    {
        $result = $this->get('/');

        $result->assertOK();
        $result->assertSee('ShopEase');
        $result->assertSee('Belanja Kebutuhan Harian Lebih Mudah, Cepat, dan Terpercaya');
        $result->assertSee('Produk Unggulan ShopEase');
        $result->assertSee('Pilih Sesuai Kebutuhan Anda');
        $result->assertSee('Cara Belanja di ShopEase');
        $result->assertSee('Elektronik');
        $result->assertSee('Headphone Bluetooth Pro ANC');
        $result->assertSee('Rp 350.000');

        // BR-002 / AC-04: inactive category and product must not be visible on public landing page
        $result->assertDontSee('Arsip Promo (Nonaktif)');
        $result->assertDontSee('Speaker Bluetooth Arsip (Nonaktif)');
    }

    public function testCatalogSearchFilterAndSortingWork(): void
    {
        $result = $this->get('/katalog?q=Kopi&sort=termurah');

        $result->assertOK();
        $result->assertSee('Kopi Arabika Gayo Roast 250g');
        $result->assertDontSee('Headphone Bluetooth Pro ANC');
        $result->assertDontSee('Speaker Bluetooth Arsip (Nonaktif)');

        // Pencarian case-insensitive (terutama untuk PostgreSQL yang peka huruf besar/kecil pada LIKE)
        $lowercase = $this->get('/katalog?q=lampu');
        $lowercase->assertOK();
        $lowercase->assertSee('Lampu Meja LED Minimalis Touch');

        $uppercase = $this->get('/katalog?q=LAMPU');
        $uppercase->assertOK();
        $uppercase->assertSee('Lampu Meja LED Minimalis Touch');
    }

    public function testCategoryRouteFiltersValidCategory(): void
    {
        $valid = $this->get('/kategori/elektronik');
        $valid->assertOK();
        $valid->assertSee('Elektronik');
        $valid->assertSee('Keyboard Mekanikal Compact 75%');
        $valid->assertDontSee('Kopi Arabika Gayo Roast 250g');
    }

    public function testInactiveCategoryThrows404(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->get('/kategori/arsip-promo');
    }

    public function testProductDetailShowsActiveProduct(): void
    {
        $valid = $this->get('/produk/headphone-bluetooth-pro-anc');
        $valid->assertOK();
        $valid->assertSee('Headphone Bluetooth Pro ANC');
        $valid->assertSee('Rp 350.000');
        $valid->assertSee('Tambah ke Keranjang');
    }

    public function testInactiveProductDetailThrows404(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->get('/produk/speaker-bluetooth-nonaktif');
    }

    public function testCartAndAuthPagesAreAccessible(): void
    {
        $this->get('/keranjang')->assertOK();
        $this->get('/login')->assertOK();
        $this->get('/register')->assertOK();
        $this->get('/health')->assertOK();
    }

    public function testAddToCartRespectsStockBoundaries(): void
    {
        $tooMany = $this->withSession([])->post('/keranjang/tambah', [
            csrf_token() => csrf_hash(),
            'slug'       => 'smartwatch-fitness-gps',
            'quantity'   => 999,
        ]);
        $tooMany->assertRedirect();
        $this->assertArrayNotHasKey('smartwatch-fitness-gps', session('shopease_cart') ?? []);

        $valid = $this->withSession([])->post('/keranjang/tambah', [
            csrf_token() => csrf_hash(),
            'slug'       => 'headphone-bluetooth-pro-anc',
            'quantity'   => 2,
        ]);
        $valid->assertRedirect();
        $this->assertSame(2, session('shopease_cart')['headphone-bluetooth-pro-anc'] ?? null);

        $cartPage = $this->withSession(['shopease_cart' => ['headphone-bluetooth-pro-anc' => 2]])->get('/keranjang');
        $cartPage->assertOK();
        $cartPage->assertSee(ProductModel::formatRupiah(350000 * 2));
    }
}
