<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;

class ProductController extends BaseController
{
    private const MAX_UPLOAD_FILES = 5;
    private const MAX_FILE_SIZE_MB = 2;
    private const ALLOWED_MIMES    = ['image/jpeg', 'image/png', 'image/webp'];
    private const ALLOWED_EXTS     = ['jpg', 'jpeg', 'png', 'webp'];

    protected ProductModel $productModel;
    protected CategoryModel $categoryModel;
    protected ProductImageModel $imageModel;

    public function __construct()
    {
        $this->productModel  = new ProductModel();
        $this->categoryModel = new CategoryModel();
        $this->imageModel    = new ProductImageModel();
    }

    public function index(): string
    {
        $search      = trim((string) $this->request->getGet('q'));
        $categoryId  = (int) ($this->request->getGet('category') ?? 0);
        $status      = trim((string) $this->request->getGet('status'));
        $stockFilter = trim((string) $this->request->getGet('stock_filter'));
        $perPage     = (int) ($this->request->getGet('per_page') ?? 8);
        $perPage     = max(4, min(50, $perPage));

        $query = $this->productModel
            ->select('products.*, categories.name AS category_name')
            ->join('categories', 'categories.id_category = products.id_category');

        if ($search !== '') {
            $insensitive = $this->productModel->db->DBDriver === 'Postgre';
            $query->like('products.name', $search, 'both', null, $insensitive);
        }

        if ($categoryId > 0) {
            $query->where('products.id_category', $categoryId);
        }

        if (in_array($status, ['tersedia', 'tidak_tersedia'], true)) {
            $query->where('products.status', $status);
        }

        if ($stockFilter === 'low') {
            $query->where('products.stock >', 0)
                ->where('products.stock <=', ProductModel::LOW_STOCK_THRESHOLD);
        } elseif ($stockFilter === 'out') {
            $query->where('products.stock', 0);
        }

        $products = $query
            ->orderBy('products.id_product', 'DESC')
            ->paginate($perPage, 'products');

        $pager      = $this->productModel->pager;
        $productIds = array_map(static fn (array $item): int => (int) $item['id_product'], $products);
        $primaryMap = $this->imageModel->getPrimaryMapForProducts($productIds);

        $stats                   = $this->productModel->getDashboardStats();
        $stats['total_categories'] = $this->categoryModel->countAllResults();

        $data = array_merge(
            $this->baseViewData('Product Management - ShopEase', 'admin_products'),
            [
                'products'        => $products,
                'pager'           => $pager,
                'primaryImages'   => $primaryMap,
                'categories'      => $this->categoryModel->orderBy('name', 'ASC')->findAll(),
                'stats'           => $stats,
                'lowStockLimit'   => ProductModel::LOW_STOCK_THRESHOLD,
                'filters'         => [
                    'q'            => $search,
                    'category'     => $categoryId,
                    'status'       => $status,
                    'stock_filter' => $stockFilter,
                ],
                'hideLayoutAlerts' => true,
            ]
        );

        return view('admin/products/index', $data);
    }

    public function create(): string
    {
        $data = array_merge(
            $this->baseViewData('Tambah Produk - ShopEase', 'admin_products'),
            [
                'categories'       => $this->categoryModel->orderBy('name', 'ASC')->findAll(),
                'hideLayoutAlerts' => true,
            ]
        );

        return view('admin/products/create', $data);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'id_category' => [
                'rules'  => 'required|is_natural_no_zero',
                'errors' => [
                    'required'           => 'Kategori produk wajib dipilih.',
                    'is_natural_no_zero' => 'Kategori produk tidak valid.',
                ],
            ],
            'name' => [
                'rules'  => 'required|min_length[3]|max_length[150]',
                'errors' => [
                    'required'   => 'Nama produk wajib diisi.',
                    'min_length' => 'Nama produk minimal 3 karakter.',
                    'max_length' => 'Nama produk maksimal 150 karakter.',
                ],
            ],
            'price' => [
                'rules'  => 'required|decimal|greater_than_equal_to[0]',
                'errors' => [
                    'required'              => 'Harga produk wajib diisi.',
                    'decimal'               => 'Harga produk harus berupa angka.',
                    'greater_than_equal_to' => 'Harga produk tidak boleh negatif.',
                ],
            ],
            'stock' => [
                'rules'  => 'required|is_natural',
                'errors' => [
                    'required'   => 'Stok produk wajib diisi.',
                    'is_natural' => 'Stok produk harus berupa bilangan bulat non-negatif.',
                ],
            ],
            'status' => [
                'rules'  => 'required|in_list[tersedia,tidak_tersedia]',
                'errors' => [
                    'required' => 'Status produk wajib dipilih.',
                    'in_list'  => 'Status produk tidak valid.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $categoryId = (int) $this->request->getPost('id_category');
        if ($this->categoryModel->find($categoryId) === null) {
            return redirect()->back()->withInput()
                ->with('errors', ['id_category' => 'Kategori yang dipilih tidak ditemukan di database.']);
        }

        [$validFiles, $uploadErrors] = $this->validateUploadedImages();
        if ($uploadErrors !== []) {
            return redirect()->back()->withInput()
                ->with('errors', $uploadErrors);
        }

        $name       = trim((string) $this->request->getPost('name'));
        $slug       = $this->generateUniqueSlug($name);
        $movedPaths = [];
        $db         = $this->productModel->db;

        $db->transBegin();

        try {
            $productId = $this->productModel->insert([
                'id_category' => $categoryId,
                'name'        => $name,
                'slug'        => $slug,
                'description' => trim((string) $this->request->getPost('description')),
                'price'       => (string) $this->request->getPost('price'),
                'stock'       => (int) $this->request->getPost('stock'),
                'status'      => (string) $this->request->getPost('status'),
            ], true);

            if (! $productId) {
                throw new \RuntimeException('Gagal menyimpan data produk.');
            }

            $movedPaths = $this->persistImages((int) $productId, $validFiles);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal saat menyimpan produk.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            $this->cleanupFiles($movedPaths);

            return redirect()->back()->withInput()
                ->with('errors', ['upload' => 'Terjadi kesalahan saat menyimpan produk: ' . $e->getMessage()]);
        }

        return redirect()->to('/admin/products')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        $product = $this->productModel->find($id);
        if ($product === null) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }

        $data = array_merge(
            $this->baseViewData('Edit Produk - ShopEase', 'admin_products'),
            [
                'product'          => $product,
                'categories'       => $this->categoryModel->orderBy('name', 'ASC')->findAll(),
                'images'           => $this->imageModel->getByProduct($id),
                'hideLayoutAlerts' => true,
            ]
        );

        return view('admin/products/edit', $data);
    }

    public function update(int $id): RedirectResponse
    {
        $product = $this->productModel->find($id);
        if ($product === null) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }

        $rules = [
            'id_category' => [
                'rules'  => 'required|is_natural_no_zero',
                'errors' => [
                    'required'           => 'Kategori produk wajib dipilih.',
                    'is_natural_no_zero' => 'Kategori produk tidak valid.',
                ],
            ],
            'name' => [
                'rules'  => 'required|min_length[3]|max_length[150]',
                'errors' => [
                    'required'   => 'Nama produk wajib diisi.',
                    'min_length' => 'Nama produk minimal 3 karakter.',
                    'max_length' => 'Nama produk maksimal 150 karakter.',
                ],
            ],
            'price' => [
                'rules'  => 'required|decimal|greater_than_equal_to[0]',
                'errors' => [
                    'required'              => 'Harga produk wajib diisi.',
                    'decimal'               => 'Harga produk harus berupa angka.',
                    'greater_than_equal_to' => 'Harga produk tidak boleh negatif.',
                ],
            ],
            'stock' => [
                'rules'  => 'required|is_natural',
                'errors' => [
                    'required'   => 'Stok produk wajib diisi.',
                    'is_natural' => 'Stok produk harus berupa bilangan bulat non-negatif.',
                ],
            ],
            'status' => [
                'rules'  => 'required|in_list[tersedia,tidak_tersedia]',
                'errors' => [
                    'required' => 'Status produk wajib dipilih.',
                    'in_list'  => 'Status produk tidak valid.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $categoryId = (int) $this->request->getPost('id_category');
        if ($this->categoryModel->find($categoryId) === null) {
            return redirect()->back()->withInput()
                ->with('errors', ['id_category' => 'Kategori yang dipilih tidak ditemukan di database.']);
        }

        [$validFiles, $uploadErrors] = $this->validateUploadedImages();
        if ($uploadErrors !== []) {
            return redirect()->back()->withInput()
                ->with('errors', $uploadErrors);
        }

        $name       = trim((string) $this->request->getPost('name'));
        $slug       = url_title($name, '-', true) . '-' . $id;
        $movedPaths = [];
        $db         = $this->productModel->db;

        $db->transBegin();

        try {
            $this->productModel->update($id, [
                'id_category' => $categoryId,
                'name'        => $name,
                'slug'        => $slug,
                'description' => trim((string) $this->request->getPost('description')),
                'price'       => (string) $this->request->getPost('price'),
                'stock'       => (int) $this->request->getPost('stock'),
                'status'      => (string) $this->request->getPost('status'),
            ]);

            $movedPaths = $this->persistImages($id, $validFiles);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal saat memperbarui produk.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            $this->cleanupFiles($movedPaths);

            return redirect()->back()->withInput()
                ->with('errors', ['upload' => 'Terjadi kesalahan saat memperbarui produk: ' . $e->getMessage()]);
        }

        return redirect()->to('/admin/products')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $product = $this->productModel->find($id);
        if ($product === null) {
            return redirect()->back()
                ->with('error', 'Produk tidak ditemukan.');
        }

        $images = $this->imageModel->where('id_product', $id)->findAll();
        foreach ($images as $image) {
            $path = $this->uploadDirectory() . $image['image'];
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $this->productModel->delete($id);

        return redirect()->to('/admin/products')
            ->with('success', 'Produk berhasil dihapus.');
    }

    /**
     * Tugas 3 — Inventory Management: pembaruan cepat stok & status ketersediaan produk.
     */
    public function updateStock(int $id): RedirectResponse
    {
        $product = $this->productModel->find($id);
        if ($product === null) {
            return redirect()->to('/admin/products')
                ->with('error', 'Produk tidak ditemukan.');
        }

        $rules = [
            'stock' => [
                'rules'  => 'required|is_natural',
                'errors' => [
                    'required'   => 'Nilai stok wajib diisi.',
                    'is_natural' => 'Stok harus berupa bilangan bulat non-negatif.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $stock  = (int) $this->request->getPost('stock');
        $status = (string) ($this->request->getPost('status') ?? '');

        $updateData = ['stock' => $stock];
        if (in_array($status, ['tersedia', 'tidak_tersedia'], true)) {
            $updateData['status'] = $status;
        } else {
            $updateData['status'] = $stock > 0 ? 'tersedia' : 'tidak_tersedia';
        }

        $this->productModel->update($id, $updateData);

        return redirect()->back()
            ->with('success', 'Stok produk "' . $product['name'] . '" berhasil diperbarui menjadi ' . $stock . '.');
    }

    /**
     * Tugas 2 — Product Image Gallery: menetapkan gambar utama produk.
     */
    public function setPrimaryImage(int $productId, int $imageId): RedirectResponse
    {
        $image = $this->imageModel
            ->where('id_product', $productId)
            ->where('id_image', $imageId)
            ->first();

        if ($image === null) {
            return redirect()->to('/admin/products/edit/' . $productId)
                ->with('error', 'Gambar produk tidak ditemukan.');
        }

        $this->imageModel->setPrimary($productId, $imageId);

        return redirect()->to('/admin/products/edit/' . $productId)
            ->with('success', 'Gambar utama produk berhasil diperbarui.');
    }

    /**
     * Tugas 2 — Product Image Gallery: menghapus gambar individual & file fisiknya.
     */
    public function deleteImage(int $productId, int $imageId): RedirectResponse
    {
        $image = $this->imageModel
            ->where('id_product', $productId)
            ->where('id_image', $imageId)
            ->first();

        if ($image === null) {
            return redirect()->to('/admin/products/edit/' . $productId)
                ->with('error', 'Gambar produk tidak ditemukan.');
        }

        $path = $this->uploadDirectory() . $image['image'];
        if (is_file($path)) {
            @unlink($path);
        }

        $this->imageModel->delete($imageId);
        $this->imageModel->ensurePrimaryExists($productId);

        return redirect()->to('/admin/products/edit/' . $productId)
            ->with('success', 'Gambar produk berhasil dihapus.');
    }

    /**
     * Validasi server-side terhadap seluruh file gambar yang diunggah.
     *
     * @return array{0: list<UploadedFile>, 1: array<string, string>}
     */
    private function validateUploadedImages(): array
    {
        $files = $this->request->getFileMultiple('images');
        if (! is_array($files) || $files === []) {
            return [[], []];
        }

        $validFiles = [];
        $errors     = [];

        foreach ($files as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if (! $file->isValid()) {
                $errors['images_' . $index] = 'Gagal mengunggah gambar: ' . $file->getErrorString();
                continue;
            }

            $mime = (string) $file->getMimeType();
            $ext  = strtolower((string) $file->getExtension());

            if (! in_array($mime, self::ALLOWED_MIMES, true) || ! in_array($ext, self::ALLOWED_EXTS, true)) {
                $errors['images_' . $index] = 'Format gambar "' . $file->getClientName() . '" tidak didukung. Gunakan JPG, PNG, atau WEBP.';
                continue;
            }

            if (@getimagesize($file->getTempName()) === false) {
                $errors['images_' . $index] = 'File "' . $file->getClientName() . '" bukan gambar yang valid.';
                continue;
            }

            if ($file->getSizeByUnit('mb') > self::MAX_FILE_SIZE_MB) {
                $errors['images_' . $index] = 'Ukuran gambar "' . $file->getClientName() . '" melebihi batas maksimal 2 MB.';
                continue;
            }

            $validFiles[] = $file;
        }

        if (count($validFiles) > self::MAX_UPLOAD_FILES) {
            $errors['images_count'] = 'Maksimal ' . self::MAX_UPLOAD_FILES . ' gambar dapat diunggah sekaligus.';
        }

        return [$validFiles, $errors];
    }

    /**
     * Memindahkan gambar yang sudah tervalidasi ke direktori upload dan menyimpannya ke DB.
     *
     * @param list<UploadedFile> $files
     *
     * @return list<string>
     */
    private function persistImages(int $productId, array $files): array
    {
        if ($files === []) {
            return [];
        }

        $directory = $this->uploadDirectory();
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Direktori upload gambar tidak dapat dibuat.');
        }

        $hasPrimary = $this->imageModel
            ->where('id_product', $productId)
            ->where('is_primary', 1)
            ->countAllResults() > 0;

        $movedPaths = [];

        foreach ($files as $file) {
            if ($file->hasMoved()) {
                continue;
            }

            $filename = $file->getRandomName();
            $file->move($directory, $filename);
            $movedPaths[] = $directory . $filename;

            $isPrimary = $hasPrimary ? 0 : 1;
            $hasPrimary = true;

            $this->imageModel->insert([
                'id_product' => $productId,
                'image'      => $filename,
                'is_primary' => $isPrimary,
            ]);
        }

        return $movedPaths;
    }

    private function uploadDirectory(): string
    {
        return rtrim(FCPATH, DIRECTORY_SEPARATOR . '/') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR;
    }

    /**
     * @param list<string> $paths
     */
    private function cleanupFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = url_title($name, '-', true);
        if ($base === '') {
            $base = 'produk';
        }

        $slug = $base . '-' . time();
        while ($this->productModel->where('slug', $slug)->countAllResults() > 0) {
            $slug = $base . '-' . time() . '-' . bin2hex(random_bytes(2));
        }

        return $slug;
    }
}
