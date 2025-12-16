<?php

namespace App\Controllers;

use App\Services\WebhookService;
use App\Models\WebhookLog;
use App\Models\WooCommerceWebhook;
use App\Traits\ResponseHandler;

class WooCommerceWebhookController
{
    use ResponseHandler;

    /**
     * Handle incoming webhook from WooCommerce
     * This endpoint does NOT require authentication as it's called by WooCommerce
     */
    public function receive()
    {
        try {
            // Get raw request body
            $payload = file_get_contents('php://input');

            // Get headers
            $headers = $this->getRequestHeaders();

            // Log for debugging
            error_log("Webhook received - Topic: " . ($headers['X-WC-Webhook-Topic'] ?? 'unknown'));

            // Process webhook
            $webhookService = new WebhookService();
            $result = $webhookService->processWebhook($headers, $payload);

            // Return response
            http_response_code($result['success'] ? 200 : 400);
            echo json_encode($result);

        } catch (\Exception $e) {
            error_log("Webhook receive error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Internal server error'
            ]);
        }
    }

    /**
     * Get all webhook logs (requires authentication)
     */
    public function logs()
    {
        $userId = $_SESSION['user_id'];
        $webhookLogModel = new WebhookLog($userId);

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 50;

        $filters = [];
        if (isset($_GET['status'])) {
            $filters['status'] = $_GET['status'];
        }
        if (isset($_GET['topic'])) {
            $filters['topic'] = $_GET['topic'];
        }
        if (isset($_GET['api_id'])) {
            $filters['woocommerce_api_id'] = (int)$_GET['api_id'];
        }

        $logs = $webhookLogModel->getAll($page, $perPage, $filters);
        $total = $webhookLogModel->getTotal($filters);

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'logs' => $logs,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage)
            ]
        ]);
    }

    /**
     * Get webhook log details
     */
    public function logDetails($id)
    {
        $userId = $_SESSION['user_id'];
        $webhookLogModel = new WebhookLog($userId);

        $log = $webhookLogModel->findById($id);

        if (!$log) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Webhook log not found'
            ], 404);
            return;
        }

        // Decode payload for better display
        $log['payload_decoded'] = json_decode($log['payload'], true);

        $this->jsonResponse([
            'success' => true,
            'data' => $log
        ]);
    }

    /**
     * Get all registered webhooks
     */
    public function listWebhooks()
    {
        $userId = $_SESSION['user_id'];
        $webhookModel = new WooCommerceWebhook($userId);

        $webhooks = $webhookModel->getAll();

        $this->jsonResponse([
            'success' => true,
            'data' => $webhooks
        ]);
    }

    /**
     * Delete a webhook
     */
    public function deleteWebhook($id)
    {
        $userId = $_SESSION['user_id'];
        $webhookModel = new WooCommerceWebhook($userId);

        $webhook = $webhookModel->findById($id);
        if (!$webhook) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Webhook not found'
            ], 404);
            return;
        }

        // Delete from WooCommerce
        try {
            $wooCommerceService = new \App\Services\WooCommerceService($webhook['woocommerce_api_id']);
            $wooCommerceService->deleteWebhook($webhook['woocommerce_webhook_id']);
        } catch (\Exception $e) {
            error_log("Failed to delete webhook from WooCommerce: " . $e->getMessage());
            // Continue with local deletion even if WooCommerce deletion fails
        }

        // Delete from local database
        $webhookModel->delete($id);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Webhook deleted successfully'
        ]);
    }

    /**
     * Get webhook statistics
     */
    public function stats()
    {
        $userId = $_SESSION['user_id'];
        $webhookLogModel = new WebhookLog($userId);

        $stats = $webhookLogModel->getStats();

        $this->jsonResponse([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Clean up old webhook logs
     */
    public function cleanup()
    {
        $userId = $_SESSION['user_id'];
        $webhookLogModel = new WebhookLog($userId);

        $days = isset($_POST['days']) ? (int)$_POST['days'] : 30;
        $deleted = $webhookLogModel->deleteOlderThan($days);

        $this->jsonResponse([
            'success' => true,
            'message' => "Deleted {$deleted} old webhook log(s)",
            'deleted_count' => $deleted
        ]);
    }

    /**
     * Get all request headers (case-insensitive)
     */
    private function getRequestHeaders(): array
    {
        $headers = [];

        // Try getallheaders() first (Apache)
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $key => $value) {
                $headers[$key] = $value;
            }
        } else {
            // Fallback for nginx and other servers
            foreach ($_SERVER as $key => $value) {
                if (substr($key, 0, 5) == 'HTTP_') {
                    $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
                    $headers[$header] = $value;
                }
            }
        }

        return $headers;
    }
}
