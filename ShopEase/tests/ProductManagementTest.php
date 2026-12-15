<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Tests\Support\Fixture;

/**
 * End-to-end HTTP verification of all Hands-On Lab Product Management scenarios:
 * - Scenario 1: Tambah kategori
 * - Scenario 2: Tambah produk
 * - Scenario 3: Produk tanpa kategori -> ditolak
 * - Scenario 4: Edit produk
 * - Scenario 5: Hapus produk (beserta file gambar)
 * - Scenario 6: Upload gambar (JPG/PNG/WEBP + validasi MIME/ukuran)
 * - Scenario 7: Tambah produk dengan stok 0
 * - Scenario 8: Hapus kategori yang masih digunakan -> ditolak
 * - Scenario 9: Customer membuka halaman Admin -> akses ditolak
 * - Scenario 10: Operator membuka halaman produk -> akses diizinkan
 * - Tugas 1: Search, Category filter, Pagination
 * - Tugas 2: Product Image Gallery (multiple upload, set primary, delete individual image)
 * - Tugas 3: Inventory Management (quick stock update, low stock & out of stock filters)
 * - Tugas 4: Dashboard Product stats
 */
final class ProductManagementTest extends TestCase
{
    private Fixture $fixture;
    private int $cookieCounter = 0;

    /** @var list<string> */
    private array $tempFiles = [];

    /** @var list<string> */
    private array $uploadedFilesToClean = [];

    protected function setUp(): void
    {
        if (
            ! extension_loaded('sqlite3')
            || ! extension_loaded('curl')
            || ! function_exists('proc_open')
        ) {
            self::markTestSkipped('SQLite3, cURL, and proc_open extensions are required.');
        }

        $this->fixture = new Fixture();
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        foreach ($this->uploadedFilesToClean as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        if (isset($this->fixture)) {
            $this->fixture->close();
        }
    }

    public function testScenario9And10RoleAccessControlForAdminOperatorAndCustomer(): void
    {
        // Guest accessing /admin/products -> redirect /login
        $guest = $this->client();
        $guestRes = $this->request($guest, '/admin/products');
        self::assertSame(302, $guestRes['status']);
        self::assertStringEndsWith('/login', $guestRes['headers']['location'] ?? '');

        // Scenario 9: Customer membuka halaman Admin -> akses ditolak
        $customer = $this->loginAs('customer');
        $custProducts = $this->request($customer, '/admin/products');
        self::assertSame(302, $custProducts['status']);
        self::assertSame($this->fixture->url, $custProducts['headers']['location'] ?? '');

        $custCategories = $this->request($customer, '/admin/categories');
        self::assertSame(302, $custCategories['status']);
        self::assertSame($this->fixture->url, $custCategories['headers']['location'] ?? '');

        // Scenario 10: Operator membuka halaman produk & kategori -> akses diizinkan
        $operator = $this->loginAs('operator');
        $opProducts = $this->request($operator, '/admin/products');
        self::assertSame(200, $opProducts['status']);
        self::assertStringContainsString('Product Management', $opProducts['body']);
        self::assertStringContainsString('Tas Ransel Laptop Urban 22L', $opProducts['body']);

        $opCategories = $this->request($operator, '/admin/categories');
        self::assertSame(200, $opCategories['status']);
        self::assertStringContainsString('Daftar Kategori Produk', $opCategories['body']);

        // Admin membuka halaman produk & dashboard
        $admin = $this->loginAs('admin');
        $admProducts = $this->request($admin, '/admin/products');
        self::assertSame(200, $admProducts['status']);
        self::assertStringContainsString('Keyboard Mekanikal Compact 75%', $admProducts['body']);
    }

    public function testScenario1And8CategoryCrudAndRestrictDeleteWhenUsed(): void
    {
        $admin = $this->loginAs('admin');

        // Scenario 1: Tambah kategori
        $createPage = $this->request($admin, '/admin/categories/create');
        self::assertSame(200, $createPage['status']);

        $storeRes = $this->submit($admin, '/admin/categories/store', $createPage, [
            'name'        => 'Aksesoris Gadget',
            'description' => 'Kabel, charger, dan aksesoris gadget',
        ]);
        self::assertSame(303, $storeRes['status']);
        self::assertStringEndsWith('/admin/categories', $storeRes['headers']['location'] ?? '');

        $categoryRow = $this->fixture->database->table('categories')
            ->where('name', 'Aksesoris Gadget')
            ->get()
            ->getRowArray();
        self::assertNotNull($categoryRow);
        $newCatId = (int) $categoryRow['id_category'];

        // Edit & Update kategori
        $editPage = $this->request($admin, '/admin/categories/edit/' . $newCatId);
        self::assertSame(200, $editPage['status']);
        self::assertStringContainsString('Aksesoris Gadget', $editPage['body']);

        $updateRes = $this->submit($admin, '/admin/categories/update/' . $newCatId, $editPage, [
            'name'        => 'Aksesoris Premium',
            'description' => 'Deskripsi diperbarui',
        ]);
        self::assertSame(303, $updateRes['status']);

        $updatedCat = $this->fixture->database->table('categories')
            ->where('id_category', $newCatId)
            ->get()
            ->getRowArray();
        self::assertSame('Aksesoris Premium', $updatedCat['name']);

        // Scenario 8: Hapus kategori yang masih digunakan (Fashion = id 1) -> ditolak
        $listPage = $this->request($admin, '/admin/categories');
        $fashion = $this->fixture->database->table('categories')
            ->where('slug', 'fashion')
            ->get()
            ->getRowArray();
        self::assertNotNull($fashion);

        $deleteUsed = $this->submit($admin, '/admin/categories/delete/' . $fashion['id_category'], $listPage, []);
        self::assertSame(303, $deleteUsed['status']);

        $listAfterReject = $this->request($admin, '/admin/categories');
        self::assertStringContainsString('Kategori masih memiliki produk.', $listAfterReject['body']);

        // Pastikan kategori Fashion masih ada
        $fashionStillExists = $this->fixture->database->table('categories')
            ->where('id_category', $fashion['id_category'])
            ->get()
            ->getRowArray();
        self::assertNotNull($fashionStillExists);

        // Hapus kategori kosong (Aksesoris Premium) -> berhasil
        $deleteUnused = $this->submit($admin, '/admin/categories/delete/' . $newCatId, $listAfterReject, []);
        self::assertSame(303, $deleteUnused['status']);

        $deletedCat = $this->fixture->database->table('categories')
            ->where('id_category', $newCatId)
            ->get()
            ->getRowArray();
        self::assertNull($deletedCat);
    }

    public function testScenario2To7ProductCrudImageGalleryAndZeroStock(): void
    {
        $admin = $this->loginAs('admin');

        $fashion = $this->fixture->database->table('categories')
            ->where('slug', 'fashion')
            ->get()
            ->getRowArray();
        $elektronik = $this->fixture->database->table('categories')
            ->where('slug', 'elektronik')
            ->get()
            ->getRowArray();
        self::assertNotNull($fashion);
        self::assertNotNull($elektronik);

        // Scenario 3: Produk tanpa kategori -> ditolak
        $createPage = $this->request($admin, '/admin/products/create');
        self::assertSame(200, $createPage['status']);

        $noCat = $this->submit($admin, '/admin/products/store', $createPage, [
            'id_category' => '',
            'name'        => 'Produk Tanpa Kategori',
            'description' => 'Harus ditolak',
            'price'       => '150000',
            'stock'       => '5',
            'status'      => 'tersedia',
        ]);
        self::assertSame(303, $noCat['status']);
        $afterNoCat = $this->request($admin, '/admin/products/create');
        self::assertStringContainsString('Kategori produk wajib dipilih.', $afterNoCat['body']);

        // Scenario 2 + Scenario 6: Tambah produk + upload 2 gambar PNG valid
        $png1 = $this->createTempPng('sample1.png');
        $png2 = $this->createTempPng('sample2.png');

        $storeRes = $this->submitMultipart($admin, '/admin/products/store', $afterNoCat, [
            'id_category' => (string) $fashion['id_category'],
            'name'        => 'Kemeja Linen Modern',
            'description' => 'Kemeja breathable untuk kerja',
            'price'       => '249000',
            'stock'       => '12',
            'status'      => 'tersedia',
            'images[0]'   => new \CURLFile($png1, 'image/png', 'sample1.png'),
            'images[1]'   => new \CURLFile($png2, 'image/png', 'sample2.png'),
        ]);
        self::assertSame(303, $storeRes['status']);
        self::assertStringEndsWith('/admin/products', $storeRes['headers']['location'] ?? '');

        $product = $this->fixture->database->table('products')
            ->where('name', 'Kemeja Linen Modern')
            ->get()
            ->getRowArray();
        self::assertNotNull($product);
        $productId = (int) $product['id_product'];

        $images = $this->fixture->database->table('product_images')
            ->where('id_product', $productId)
            ->orderBy('id_image', 'ASC')
            ->get()
            ->getResultArray();
        self::assertCount(2, $images);
        self::assertSame(1, (int) $images[0]['is_primary']);
        self::assertSame(0, (int) $images[1]['is_primary']);

        $uploadDir = ROOTPATH . 'public/uploads/products/';
        foreach ($images as $img) {
            $fullPath = $uploadDir . $img['image'];
            $this->uploadedFilesToClean[] = $fullPath;
            self::assertFileExists($fullPath);
        }

        // Tugas 2: Set gambar kedua sebagai gambar utama
        $editPage = $this->request($admin, '/admin/products/edit/' . $productId);
        self::assertSame(200, $editPage['status']);
        self::assertStringContainsString('Galeri Gambar Produk (2)', $editPage['body']);

        $setPrimaryRes = $this->submit(
            $admin,
            '/admin/products/' . $productId . '/images/' . $images[1]['id_image'] . '/primary',
            $editPage,
            []
        );
        self::assertSame(303, $setPrimaryRes['status']);

        $img2After = $this->fixture->database->table('product_images')
            ->where('id_image', $images[1]['id_image'])
            ->get()
            ->getRowArray();
        self::assertSame(1, (int) $img2After['is_primary']);

        // Tugas 2: Hapus gambar pertama (cek file fisik ikut terhapus)
        $editPage2 = $this->request($admin, '/admin/products/edit/' . $productId);
        $delImgRes = $this->submit(
            $admin,
            '/admin/products/' . $productId . '/images/' . $images[0]['id_image'] . '/delete',
            $editPage2,
            []
        );
        self::assertSame(303, $delImgRes['status']);
        self::assertFileDoesNotExist($uploadDir . $images[0]['image']);

        // Scenario 4: Edit & update produk
        $editPage3 = $this->request($admin, '/admin/products/edit/' . $productId);
        $updateRes = $this->submit($admin, '/admin/products/update/' . $productId, $editPage3, [
            'id_category' => (string) $elektronik['id_category'],
            'name'        => 'Kemeja Linen Updated',
            'description' => 'Deskripsi terbaru',
            'price'       => '275000',
            'stock'       => '8',
            'status'      => 'tersedia',
        ]);
        self::assertSame(303, $updateRes['status']);

        $updatedProduct = $this->fixture->database->table('products')
            ->where('id_product', $productId)
            ->get()
            ->getRowArray();
        self::assertSame('Kemeja Linen Updated', $updatedProduct['name']);
        self::assertSame(8, (int) $updatedProduct['stock']);

        // Scenario 5: Hapus produk (cek file gambar sisa juga terhapus)
        $listPage = $this->request($admin, '/admin/products');
        $deleteRes = $this->submit($admin, '/admin/products/delete/' . $productId, $listPage, []);
        self::assertSame(303, $deleteRes['status']);
        self::assertNull(
            $this->fixture->database->table('products')->where('id_product', $productId)->get()->getRowArray()
        );
        self::assertFileDoesNotExist($uploadDir . $images[1]['image']);

        // Scenario 7: Tambah produk dengan stok 0 -> data tersimpan
        $createZeroPage = $this->request($admin, '/admin/products/create');
        $storeZero = $this->submit($admin, '/admin/products/store', $createZeroPage, [
            'id_category' => (string) $fashion['id_category'],
            'name'        => 'Produk Stok Kosong',
            'description' => 'Pre-order item',
            'price'       => '99000',
            'stock'       => '0',
            'status'      => 'tidak_tersedia',
        ]);
        self::assertSame(303, $storeZero['status']);

        $zeroProduct = $this->fixture->database->table('products')
            ->where('name', 'Produk Stok Kosong')
            ->get()
            ->getRowArray();
        self::assertNotNull($zeroProduct);
        self::assertSame(0, (int) $zeroProduct['stock']);
    }

    public function testTugas1And3And4SearchFilterPaginationInventoryAndDashboard(): void
    {
        $admin = $this->loginAs('admin');

        // Tugas 1: Pencarian berdasarkan nama produk
        $searchRes = $this->request($admin, '/admin/products?q=Headphone');
        self::assertSame(200, $searchRes['status']);
        self::assertStringContainsString('Headphone Bluetooth Pro ANC', $searchRes['body']);
        self::assertStringNotContainsString('Tas Ransel Laptop Urban 22L', $searchRes['body']);

        // Tugas 1: Filter berdasarkan kategori
        $olahraga = $this->fixture->database->table('categories')
            ->where('slug', 'olahraga')
            ->get()
            ->getRowArray();
        $catRes = $this->request($admin, '/admin/products?category=' . $olahraga['id_category']);
        self::assertSame(200, $catRes['status']);
        self::assertStringContainsString('Paket Skincare Hidrasi Harian', $catRes['body']);
        self::assertStringNotContainsString('Headphone Bluetooth Pro ANC', $catRes['body']);

        // Tugas 1: Pagination (per_page=4 dengan 9 produk awal -> 3 halaman)
        $page1 = $this->request($admin, '/admin/products?per_page=4');
        self::assertSame(200, $page1['status']);
        self::assertStringContainsString('Halaman 1 dari 3', $page1['body']);

        $page2 = $this->request($admin, '/admin/products?per_page=4&page_products=2');
        self::assertSame(200, $page2['status']);
        self::assertStringContainsString('Halaman 2 dari 3', $page2['body']);

        // Tugas 3: Filter stok rendah & stok habis + Quick Update Stok
        $lowStockRes = $this->request($admin, '/admin/products?stock_filter=low');
        self::assertSame(200, $lowStockRes['status']);
        self::assertStringContainsString('Smartwatch Fitness GPS Series 4', $lowStockRes['body']);
        self::assertStringContainsString('Tumbler Stainless Vacuum 600ml', $lowStockRes['body']);
        self::assertStringNotContainsString('Speaker Bluetooth Arsip (Nonaktif)', $lowStockRes['body']);

        $outStockRes = $this->request($admin, '/admin/products?stock_filter=out');
        self::assertSame(200, $outStockRes['status']);
        self::assertStringContainsString('Speaker Bluetooth Arsip (Nonaktif)', $outStockRes['body']);
        self::assertStringNotContainsString('Headphone Bluetooth Pro ANC', $outStockRes['body']);

        // Quick update stock Speaker Bluetooth Arsip dari 0 menjadi 20
        $archived = $this->fixture->database->table('products')
            ->where('slug', 'speaker-bluetooth-nonaktif')
            ->get()
            ->getRowArray();
        self::assertNotNull($archived);

        $stockRes = $this->submit($admin, '/admin/products/stock/' . $archived['id_product'], $outStockRes, [
            'stock' => '20',
        ]);
        self::assertSame(303, $stockRes['status']);

        $archivedUpdated = $this->fixture->database->table('products')
            ->where('id_product', $archived['id_product'])
            ->get()
            ->getRowArray();
        self::assertSame(20, (int) $archivedUpdated['stock']);
        self::assertSame('tersedia', $archivedUpdated['status']);

        // Tugas 4: Dashboard Product stats pada /admin
        $adminDash = $this->request($admin, '/admin');
        self::assertSame(200, $adminDash['status']);
        self::assertStringContainsString('Total Produk / Kategori', $adminDash['body']);
        self::assertStringContainsString('Omzet Terverifikasi', $adminDash['body']);
    }

    private function loginAs(string $role): string
    {
        $client    = $this->client();
        $loginPage = $this->request($client, '/login');
        $res       = $this->submit($client, '/login', $loginPage, [
            'email'    => $this->fixture->accounts[$role]['email'],
            'password' => $this->fixture->accounts[$role]['password'],
        ]);
        self::assertSame(303, $res['status']);

        return $client;
    }

    private function createTempPng(string $name): string
    {
        // Valid 1x1 PNG binary
        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=',
            true
        );
        $path = $this->fixture->directory . DIRECTORY_SEPARATOR . $name;
        file_put_contents($path, (string) $pngBinary);
        $this->tempFiles[] = $path;

        return $path;
    }

    private function client(): string
    {
        return $this->fixture->directory . '/cookies-' . (++$this->cookieCounter) . '.txt';
    }

    /**
     * @param array<string, mixed>|null $post
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function request(string $cookieFile, string $path, ?array $post = null, bool $multipart = false): array
    {
        $headers = [];
        $client  = curl_init($this->fixture->url . ltrim($path, '/'));
        curl_setopt_array($client, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEFILE     => $cookieFile,
            CURLOPT_COOKIEJAR      => $cookieFile,
            CURLOPT_NOPROXY        => '127.0.0.1',
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$headers): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return strlen($line);
            },
        ]);

        if ($post !== null) {
            curl_setopt($client, CURLOPT_POST, true);
            curl_setopt($client, CURLOPT_POSTFIELDS, $multipart ? $post : http_build_query($post));
        }

        $body = (string) curl_exec($client);
        self::assertSame(0, curl_errno($client), curl_error($client));

        return [
            'status'  => (int) curl_getinfo($client, CURLINFO_RESPONSE_CODE),
            'headers' => $headers,
            'body'    => $body,
        ];
    }

    /**
     * @param array{status: int, headers: array<string, string>, body: string} $page
     * @param array<string, string>                                            $fields
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function submit(string $cookieFile, string $path, array $page, array $fields): array
    {
        [$csrfName, $csrfValue] = $this->extractCsrf($page['body']);

        return $this->request($cookieFile, $path, [$csrfName => $csrfValue] + $fields, false);
    }

    /**
     * @param array{status: int, headers: array<string, string>, body: string} $page
     * @param array<string, mixed>                                             $fields
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function submitMultipart(string $cookieFile, string $path, array $page, array $fields): array
    {
        [$csrfName, $csrfValue] = $this->extractCsrf($page['body']);

        return $this->request($cookieFile, $path, [$csrfName => $csrfValue] + $fields, true);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function extractCsrf(string $html): array
    {
        $matched = preg_match('/<input[^>]+type="hidden"[^>]+name="(csrf_[^"]+)"[^>]+value="([^"]+)"/i', $html, $matches)
            || preg_match('/<input[^>]+name="(csrf_[^"]+)"[^>]+value="([^"]+)"/i', $html, $matches);
        self::assertTrue($matched, 'CSRF token input not found in form HTML.');

        return [$matches[1], $matches[2]];
    }
}
