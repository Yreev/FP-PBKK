<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderItemModel extends Model
{
    protected $table         = 'order_items';
    protected $primaryKey    = 'id_order_item';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_order',
        'id_product',
        'product_name',
        'price',
        'quantity',
        'subtotal',
        'created_at',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
