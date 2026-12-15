<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class CategoryController extends BaseController
{
    protected CategoryModel $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new CategoryModel();
    }

    public function index(): string
    {
        $data = array_merge(
            $this->baseViewData('Manajemen Kategori - ShopEase', 'admin_categories'),
            [
                'categories'       => $this->categoryModel->getWithProductCounts(),
                'hideLayoutAlerts' => true,
            ]
        );

        return view('admin/categories/index', $data);
    }

    public function create(): string
    {
        $data = array_merge(
            $this->baseViewData('Tambah Kategori - ShopEase', 'admin_categories'),
            [
                'hideLayoutAlerts' => true,
            ]
        );

        return view('admin/categories/create', $data);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'name' => [
                'rules'  => 'required|min_length[3]|max_length[100]',
                'errors' => [
                    'required'   => 'Nama kategori wajib diisi.',
                    'min_length' => 'Nama kategori minimal 3 karakter.',
                    'max_length' => 'Nama kategori maksimal 100 karakter.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $this->categoryModel->insert([
            'name'        => $name,
            'slug'        => $this->generateUniqueSlug($name),
            'description' => trim((string) $this->request->getPost('description')),
        ]);

        return redirect()->to('/admin/categories')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        $category = $this->categoryModel->find($id);
        if ($category === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        $data = array_merge(
            $this->baseViewData('Edit Kategori - ShopEase', 'admin_categories'),
            [
                'category'         => $category,
                'hideLayoutAlerts' => true,
            ]
        );

        return view('admin/categories/edit', $data);
    }

    public function update(int $id): RedirectResponse
    {
        $category = $this->categoryModel->find($id);
        if ($category === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        $rules = [
            'name' => [
                'rules'  => 'required|min_length[3]|max_length[100]',
                'errors' => [
                    'required'   => 'Nama kategori wajib diisi.',
                    'min_length' => 'Nama kategori minimal 3 karakter.',
                    'max_length' => 'Nama kategori maksimal 100 karakter.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $this->categoryModel->update($id, [
            'name'        => $name,
            'slug'        => url_title($name, '-', true) . '-' . $id,
            'description' => trim((string) $this->request->getPost('description')),
        ]);

        return redirect()->to('/admin/categories')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $category = $this->categoryModel->find($id);
        if ($category === null) {
            return redirect()->to('/admin/categories')
                ->with('error', 'Kategori tidak ditemukan.');
        }

        $productModel = new ProductModel();
        $hasProducts  = $productModel->where('id_category', $id)->countAllResults();

        if ($hasProducts > 0) {
            return redirect()->back()
                ->with('error', 'Kategori masih memiliki produk.');
        }

        $this->categoryModel->delete($id);

        return redirect()->to('/admin/categories')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = url_title($name, '-', true);
        if ($base === '') {
            $base = 'kategori';
        }

        $slug = $base . '-' . time();
        while ($this->categoryModel->where('slug', $slug)->countAllResults() > 0) {
            $slug = $base . '-' . time() . '-' . bin2hex(random_bytes(2));
        }

        return $slug;
    }
}
