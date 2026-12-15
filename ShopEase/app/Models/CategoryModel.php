<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table         = 'categories';
    protected $primaryKey    = 'id_category';
    protected $returnType    = 'array';
    protected $allowedFields = ['name', 'slug', 'description', 'icon', 'is_active'];
    protected $useTimestamps = true;

    /**
     * Ambil seluruh kategori beserta jumlah produk pada masing-masing kategori (Admin).
     *
     * @return list<array<string, mixed>>
     */
    public function getWithProductCounts(): array
    {
        return $this->select('categories.*, COUNT(products.id_product) AS product_count')
            ->join('products', 'products.id_category = categories.id_category', 'left')
            ->groupBy('categories.id_category')
            ->orderBy('categories.id_category', 'DESC')
            ->findAll();
    }

    /**
     * Ambil kategori aktif beserta jumlah produk aktif (Storefront publik — BR-002).
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveWithCounts(): array
    {
        $categories = $this->where('is_active', 1)
            ->orderBy('id_category', 'ASC')
            ->findAll();

        $counts = $this->db->table('products')
            ->select('id_category, COUNT(id_product) AS total')
            ->where('status', 'tersedia')
            ->groupBy('id_category')
            ->get()
            ->getResultArray();

        $countMap = [];
        foreach ($counts as $row) {
            $countMap[(int) $row['id_category']] = (int) $row['total'];
        }

        $accents = [
            'elektronik'   => '#03ac0e',
            'fashion'      => '#0d6efd',
            'rumah-kantor' => '#f59e0b',
            'olahraga'     => '#dc2626',
            'kuliner-kopi' => '#7c3aed',
        ];

        foreach ($categories as &$category) {
            $category['product_count'] = $countMap[(int) $category['id_category']] ?? 0;
            $category['accent']        = $accents[$category['slug']] ?? '#03ac0e';
        }
        unset($category);

        return $categories;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findActiveBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)
            ->where('is_active', 1)
            ->first();
    }
}
