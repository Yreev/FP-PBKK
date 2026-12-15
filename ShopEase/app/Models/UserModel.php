<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id_user';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'address',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Find a user record by normalized email address.
     *
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $normalized = strtolower(trim($email));
        if ($normalized === '') {
            return null;
        }

        return $this->where('email', $normalized)->first();
    }

    /**
     * Count registered accounts grouped by role.
     *
     * @return array{customer: int, admin: int, operator: int, total: int}
     */
    public function countByRole(): array
    {
        $counts = [
            'customer' => 0,
            'admin'    => 0,
            'operator' => 0,
            'total'    => 0,
        ];

        $rows = $this->select('role, COUNT(*) AS aggregate')
            ->groupBy('role')
            ->findAll();

        foreach ($rows as $row) {
            $role = (string) ($row['role'] ?? '');
            if (isset($counts[$role])) {
                $counts[$role] = (int) $row['aggregate'];
                $counts['total'] += (int) $row['aggregate'];
            }
        }

        return $counts;
    }
}
