<?php

namespace App\Models;

use PDO;

class WooCommerceWebhook
{
    private $db;
    private $userId;
    protected $table = 'woocommerce_webhooks';

    public function __construct($userId = null)
    {
        require_once __DIR__ . '/../../config/database.php';
        $this->db = getMasterConnection();
        $this->userId = $userId ?? ($_SESSION['user_id'] ?? null);
    }

    /**
     * Create a new webhook record
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (
            user_id,
            woocommerce_api_id,
            woocommerce_webhook_id,
            name,
            topic,
            delivery_url,
            secret,
            status,
            created_at
        ) VALUES (
            :user_id,
            :woocommerce_api_id,
            :woocommerce_webhook_id,
            :name,
            :topic,
            :delivery_url,
            :secret,
            :status,
            NOW()
        )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'user_id' => $data['user_id'],
            'woocommerce_api_id' => $data['woocommerce_api_id'],
            'woocommerce_webhook_id' => $data['woocommerce_webhook_id'],
            'name' => $data['name'],
            'topic' => $data['topic'],
            'delivery_url' => $data['delivery_url'],
            'secret' => $data['secret'],
            'status' => $data['status'] ?? 'active'
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update webhook status
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = "UPDATE {$this->table}
                SET status = :status, updated_at = NOW()
                WHERE id = :id";

        if ($this->userId) {
            $sql .= " AND user_id = :user_id";
        }

        $stmt = $this->db->prepare($sql);

        $params = [
            'id' => $id,
            'status' => $status
        ];

        if ($this->userId) {
            $params['user_id'] = $this->userId;
        }

        return $stmt->execute($params);
    }

    /**
     * Find webhook by WooCommerce webhook ID
     */
    public function findByWooCommerceId(int $apiId, int $webhookId): ?array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE woocommerce_api_id = :api_id
                AND woocommerce_webhook_id = :webhook_id";

        if ($this->userId) {
            $sql .= " AND user_id = :user_id";
        }

        $stmt = $this->db->prepare($sql);

        $params = [
            'api_id' => $apiId,
            'webhook_id' => $webhookId
        ];

        if ($this->userId) {
            $params['user_id'] = $this->userId;
        }

        $stmt->execute($params);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Get all webhooks for a specific API
     */
    public function getByApiId(int $apiId): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE woocommerce_api_id = :api_id";

        if ($this->userId) {
            $sql .= " AND user_id = :user_id";
        }

        $sql .= " ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);

        $params = ['api_id' => $apiId];
        if ($this->userId) {
            $params['user_id'] = $this->userId;
        }

        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get all webhooks for current user
     */
    public function getAll(): array
    {
        $sql = "SELECT w.*, wa.store_name, wa.store_url
                FROM {$this->table} w
                LEFT JOIN woocommerce_apis wa ON w.woocommerce_api_id = wa.id
                WHERE 1=1";

        $params = [];

        if ($this->userId) {
            $sql .= " AND w.user_id = :user_id";
            $params['user_id'] = $this->userId;
        }

        $sql .= " ORDER BY w.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Delete webhook
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";

        if ($this->userId) {
            $sql .= " AND user_id = :user_id";
        }

        $stmt = $this->db->prepare($sql);

        $params = ['id' => $id];
        if ($this->userId) {
            $params['user_id'] = $this->userId;
        }

        return $stmt->execute($params);
    }

    /**
     * Delete webhooks by API ID
     */
    public function deleteByApiId(int $apiId): bool
    {
        $sql = "DELETE FROM {$this->table}
                WHERE woocommerce_api_id = :api_id";

        if ($this->userId) {
            $sql .= " AND user_id = :user_id";
        }

        $stmt = $this->db->prepare($sql);

        $params = ['api_id' => $apiId];
        if ($this->userId) {
            $params['user_id'] = $this->userId;
        }

        return $stmt->execute($params);
    }

    /**
     * Find webhook by ID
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
     * Delete all webhooks for the current user
     */
    public function deleteAllForUser(): bool
    {
        if (!$this->userId) {
            return false;
        }

        $sql = "DELETE FROM {$this->table} WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['user_id' => $this->userId]);
    }
}
