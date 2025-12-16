<?php

namespace App\Models;

use PDO;

class WebhookLog
{
    private $db;
    private $userId;
    protected $table = 'webhook_logs';

    public function __construct($userId = null)
    {
        require_once __DIR__ . '/../../config/database.php';
        $this->db = getMasterConnection();
        $this->userId = $userId ?? ($_SESSION['user_id'] ?? null);
    }

    /**
     * Create a new webhook log entry
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (
            user_id,
            woocommerce_api_id,
            webhook_id,
            topic,
            resource,
            event,
            payload,
            signature,
            signature_valid,
            status,
            created_at
        ) VALUES (
            :user_id,
            :woocommerce_api_id,
            :webhook_id,
            :topic,
            :resource,
            :event,
            :payload,
            :signature,
            :signature_valid,
            :status,
            NOW()
        )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'user_id' => $data['user_id'],
            'woocommerce_api_id' => $data['woocommerce_api_id'] ?? null,
            'webhook_id' => $data['webhook_id'] ?? null,
            'topic' => $data['topic'],
            'resource' => $data['resource'],
            'event' => $data['event'],
            'payload' => is_array($data['payload']) ? json_encode($data['payload']) : $data['payload'],
            'signature' => $data['signature'] ?? null,
            'signature_valid' => $data['signature_valid'] ?? 0,
            'status' => $data['status'] ?? 'pending'
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update webhook log status
     */
    public function updateStatus(int $id, string $status, ?string $errorMessage = null): bool
    {
        $sql = "UPDATE {$this->table}
                SET status = :status,
                    error_message = :error_message,
                    processed_at = NOW()
                WHERE id = :id";

        if ($this->userId) {
            $sql .= " AND user_id = :user_id";
        }

        $stmt = $this->db->prepare($sql);

        $params = [
            'id' => $id,
            'status' => $status,
            'error_message' => $errorMessage
        ];

        if ($this->userId) {
            $params['user_id'] = $this->userId;
        }

        return $stmt->execute($params);
    }

    /**
     * Get webhook log by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";

        if ($this->userId) {
            $sql .= " AND user_id = :user_id";
        }

        $stmt = $this->db->prepare($sql);

        $params = ['id' => $id];
        if ($this->userId) {
            $params['user_id'] = $this->userId;
        }

        $stmt->execute($params);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Get all webhook logs with pagination
     */
    public function getAll(int $page = 1, int $perPage = 50, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT wl.*, wa.store_url, wa.store_name
                FROM {$this->table} wl
                LEFT JOIN woocommerce_apis wa ON wl.woocommerce_api_id = wa.id
                WHERE 1=1";

        $params = [];

        if ($this->userId) {
            $sql .= " AND wl.user_id = :user_id";
            $params['user_id'] = $this->userId;
        }

        if (!empty($filters['status'])) {
            $sql .= " AND wl.status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['topic'])) {
            $sql .= " AND wl.topic = :topic";
            $params['topic'] = $filters['topic'];
        }

        if (!empty($filters['woocommerce_api_id'])) {
            $sql .= " AND wl.woocommerce_api_id = :woocommerce_api_id";
            $params['woocommerce_api_id'] = $filters['woocommerce_api_id'];
        }

        $sql .= " ORDER BY wl.created_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get total count of webhook logs
     */
    public function getTotal(array $filters = []): int
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE 1=1";
        $params = [];

        if ($this->userId) {
            $sql .= " AND user_id = :user_id";
            $params['user_id'] = $this->userId;
        }

        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['topic'])) {
            $sql .= " AND topic = :topic";
            $params['topic'] = $filters['topic'];
        }

        if (!empty($filters['woocommerce_api_id'])) {
            $sql .= " AND woocommerce_api_id = :woocommerce_api_id";
            $params['woocommerce_api_id'] = $filters['woocommerce_api_id'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
    }

    /**
     * Delete old webhook logs (cleanup)
     */
    public function deleteOlderThan(int $days = 30): int
    {
        $sql = "DELETE FROM {$this->table}
                WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY)";

        if ($this->userId) {
            $sql .= " AND user_id = :user_id";
        }

        $stmt = $this->db->prepare($sql);

        $params = ['days' => $days];
        if ($this->userId) {
            $params['user_id'] = $this->userId;
        }

        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Get statistics for webhook logs
     */
    public function getStats(): array
    {
        $sql = "SELECT
                    status,
                    COUNT(*) as count,
                    MAX(created_at) as last_received
                FROM {$this->table}
                WHERE 1=1";

        $params = [];

        if ($this->userId) {
            $sql .= " AND user_id = :user_id";
            $params['user_id'] = $this->userId;
        }

        $sql .= " GROUP BY status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
