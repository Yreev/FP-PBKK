<?php

namespace App\Models;

use CodeIgniter\Model;

class CartModel extends Model
{
    protected $table         = 'carts';
    protected $primaryKey    = 'id_cart';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_user'];
    protected $useTimestamps = true;

    /**
     * Ambil atau buat keranjang persisten untuk user yang terautentikasi.
     *
     * @return array<string, mixed>
     */
    public function getOrCreateForUser(int $userId): array
    {
        $cart = $this->where('id_user', $userId)->first();
        if ($cart !== null) {
            return $cart;
        }

        $id = (int) $this->insert(['id_user' => $userId], true);

        return $this->find($id) ?? ['id_cart' => $id, 'id_user' => $userId];
    }
}
