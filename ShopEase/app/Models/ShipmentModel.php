<?php

namespace App\Models;

use CodeIgniter\Model;

class ShipmentModel extends Model
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_PACKED    = 'packed';
    public const STATUS_SHIPPED   = 'shipped';
    public const STATUS_DELIVERED = 'delivered';

    protected $table         = 'shipments';
    protected $primaryKey    = 'id_shipment';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_order',
        'courier',
        'tracking_number',
        'shipment_status',
        'shipped_at',
        'delivered_at',
        'updated_by',
    ];
    protected $useTimestamps = true;
}
