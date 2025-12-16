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

            // DEBUG: Log all headers to see what we are actually getting
            error_log("Webhook Debug - All Headers: " . json_encode($headers));
            error_log("Webhook Debug - SERVER keys: " . json_encode(array_keys($_SERVER)));

            // Log for debugging
            $topic = $headers['x-wc-webhook-topic'] ?? $headers['X-WC-Webhook-Topic'] ?? 'unknown';
            error_log("Webhook received - Topic: " . $topic);

            // Handle WooCommerce Ping (webhook_id=...)
            // This request is sent when a webhook is created/updated to verify the URL
            // It often comes as x-www-form-urlencoded and might lack some headers in some environments
            if (strpos($payload, 'webhook_id=') === 0 || (isset($_POST['webhook_id']) && empty($payload))) {
                error_log("WooCommerce Ping received. Payload: " . $payload);
                http_response_code(200);
                echo json_encode(['success' => true, 'message' => 'Ping received']);
                return;
            }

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
            // Get API credentials to initialize WooCommerceService
            require_once __DIR__ . '/../../config/database.php';
            $conn = getMasterConnection();
            $apiModel = new \App\Models\WooCommerceAPI($conn, $userId);
            $apiConfig = $apiModel->getById($webhook['woocommerce_api_id']);

            if ($apiConfig) {
                $wooCommerceService = new \App\Services\WooCommerceService(
                    $apiConfig['store_url'],
                    $apiConfig['consumer_key'],
                    $apiConfig['consumer_secret'],
                    $apiConfig['app_password'],
                    false,
                    $apiConfig['app_username'] ?? null
                );
                $wooCommerceService->deleteWebhook($webhook['woocommerce_webhook_id']);
            } else {
                error_log("WooCommerce API config not found for ID: " . $webhook['woocommerce_api_id']);
            }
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
                // Normalize keys to handle case sensitivity
                $headers[$key] = $value;
                // Also add lowercase version for easier lookup
                $headers[strtolower($key)] = $value;
            }
        }

        // Fallback/Supplement from $_SERVER
        foreach ($_SERVER as $key => $value) {
            if (substr($key, 0, 5) == 'HTTP_') {
                $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
                $headers[$header] = $value;
                $headers[strtolower($header)] = $value;
            }
        }

        // Explicitly check for WC headers in $_SERVER in case the loop missed them or they are formatted differently
        // This handles cases where headers might not be prefixed with HTTP_ or have different casing
        $wcHeaders = [
            'HTTP_X_WC_WEBHOOK_TOPIC' => 'X-WC-Webhook-Topic',
            'HTTP_X_WC_WEBHOOK_RESOURCE' => 'X-WC-Webhook-Resource',
            'HTTP_X_WC_WEBHOOK_EVENT' => 'X-WC-Webhook-Event',
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => 'X-WC-Webhook-Signature',
            'HTTP_X_WC_WEBHOOK_ID' => 'X-WC-Webhook-ID',
            'HTTP_X_WC_WEBHOOK_DELIVERY_ID' => 'X-WC-Webhook-Delivery-ID',
            'HTTP_X_WC_WEBHOOK_SOURCE' => 'X-WC-Webhook-Source'
        ];

        foreach ($wcHeaders as $serverKey => $headerName) {
            if (isset($_SERVER[$serverKey])) {
                $headers[$headerName] = $_SERVER[$serverKey];
                $headers[strtolower($headerName)] = $_SERVER[$serverKey];
            }
        }

        return $headers;
    }
}
