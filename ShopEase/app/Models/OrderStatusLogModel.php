<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderStatusLogModel extends Model
{
    protected $table         = 'order_status_logs';
    protected $primaryKey    = 'id_log';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_order',
        'actor_id',
        'actor_role',
        'event_type',
        'from_status',
        'to_status',
        'note',
        'created_at',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    public function record(
        int $orderId,
        ?int $actorId,
        string $actorRole,
        string $eventType,
        ?string $fromStatus,
        string $toStatus,
        ?string $note = null
    ): void {
        $this->insert([
            'id_order'    => $orderId,
            'actor_id'    => $actorId,
            'actor_role'  => $actorRole,
            'event_type'  => $eventType,
            'from_status' => $fromStatus,
            'to_status'   => $toStatus,
            'note'        => $note,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getByOrder(int $orderId): array
    {
        return $this->select('order_status_logs.*, users.name AS actor_name')
            ->join('users', 'users.id_user = order_status_logs.actor_id', 'left')
            ->where('order_status_logs.id_order', $orderId)
            ->orderBy('order_status_logs.id_log', 'DESC')
            ->findAll();
    }
}
