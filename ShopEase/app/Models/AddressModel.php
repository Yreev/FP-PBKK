<?php

namespace App\Models;

use CodeIgniter\Model;

class AddressModel extends Model
{
    protected $table         = 'addresses';
    protected $primaryKey    = 'id_address';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_user',
        'label',
        'recipient_name',
        'phone',
        'address',
        'city',
        'province',
        'postal_code',
        'is_default',
    ];
    protected $useTimestamps = true;

    /**
     * @return list<array<string, mixed>>
     */
    public function getByUser(int $userId): array
    {
        return $this->where('id_user', $userId)
            ->orderBy('is_default', 'DESC')
            ->orderBy('id_address', 'DESC')
            ->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForUser(int $addressId, int $userId): ?array
    {
        return $this->where('id_address', $addressId)
            ->where('id_user', $userId)
            ->first();
    }

    public function setDefault(int $userId, int $addressId): void
    {
        $this->where('id_user', $userId)->set(['is_default' => 0])->update();
        $this->where('id_user', $userId)
            ->where('id_address', $addressId)
            ->set(['is_default' => 1])
            ->update();
    }
}
