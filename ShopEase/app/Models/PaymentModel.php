<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    public const STATUS_UNPAID    = 'unpaid';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_VERIFIED  = 'verified';
    public const STATUS_REJECTED  = 'rejected';

    protected $table         = 'payments';
    protected $primaryKey    = 'id_payment';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_order',
        'method',
        'amount',
        'proof_file',
        'payment_status',
        'rejection_note',
        'verified_by',
        'verified_at',
    ];
    protected $useTimestamps = true;
}
