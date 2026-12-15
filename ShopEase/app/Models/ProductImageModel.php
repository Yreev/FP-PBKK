<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductImageModel extends Model
{
    protected $table         = 'product_images';
    protected $primaryKey    = 'id_image';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_product', 'image', 'is_primary', 'created_at'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    /**
     * Ambil daftar gambar milik suatu produk dengan gambar utama di urutan pertama.
     *
     * @return list<array<string, mixed>>
     */
    public function getByProduct(int $productId): array
    {
        return $this->where('id_product', $productId)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('id_image', 'ASC')
            ->findAll();
    }

    /**
     * Peta id_product => nama file gambar utama (atau gambar pertama).
     *
     * @param list<int> $productIds
     *
     * @return array<int, string>
     */
    public function getPrimaryMapForProducts(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $rows = $this->whereIn('id_product', $productIds)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('id_image', 'ASC')
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $pid = (int) $row['id_product'];
            if (! isset($map[$pid])) {
                $map[$pid] = (string) $row['image'];
            }
        }

        return $map;
    }

    /**
     * Tetapkan satu gambar sebagai gambar utama produk.
     */
    public function setPrimary(int $productId, int $imageId): bool
    {
        $this->where('id_product', $productId)->set(['is_primary' => 0])->update();

        return $this->where('id_product', $productId)
            ->where('id_image', $imageId)
            ->set(['is_primary' => 1])
            ->update();
    }

    /**
     * Pastikan produk yang masih memiliki gambar selalu memiliki satu gambar utama.
     */
    public function ensurePrimaryExists(int $productId): void
    {
        $hasPrimary = $this->where('id_product', $productId)
            ->where('is_primary', 1)
            ->countAllResults();

        if ($hasPrimary > 0) {
            return;
        }

        $first = $this->where('id_product', $productId)
            ->orderBy('id_image', 'ASC')
            ->first();

        if ($first !== null) {
            $this->update((int) $first['id_image'], ['is_primary' => 1]);
        }
    }
}
