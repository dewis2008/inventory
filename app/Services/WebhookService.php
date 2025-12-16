<?php

namespace App\Services;

use App\Models\WebhookLog;
use App\Models\WooCommerceWebhook;
use App\Models\Product;
use App\Models\WooCommerceAPI;

class WebhookService
{
    private $webhookLogModel;
    private $webhookModel;
    private $productModel;

    public function __construct($userId = null)
    {
        require_once __DIR__ . '/../../config/database.php';
        $conn = getMasterConnection();

        $this->webhookLogModel = new WebhookLog($userId);
        $this->webhookModel = new WooCommerceWebhook($userId);
        $this->productModel = new Product($conn);
    }

    /**
     * Validate WooCommerce webhook signature
     *
     * @param string $payload Raw request body
     * @param string $signature Signature from X-WC-Webhook-Signature header
     * @param string $secret Webhook secret
     * @return bool
     */
    public function validateSignature(string $payload, string $signature, string $secret): bool
    {
        // WooCommerce uses HMAC-SHA256 for webhook signatures
        $expectedSignature = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Process incoming webhook
     *
     * @param array $headers Request headers
     * @param string $payload Raw request body
     * @return array Result of processing
     */
    public function processWebhook(array $headers, string $payload): array
    {
        try {
            // Helper to find header case-insensitively
            $findHeader = function ($name) use ($headers) {
                // Direct match
                if (isset($headers[$name])) return $headers[$name];
                // Lowercase match
                $lowerName = strtolower($name);
                if (isset($headers[$lowerName])) return $headers[$lowerName];
                // Search
                foreach ($headers as $key => $value) {
                    if (strtolower($key) === $lowerName) return $value;
                }
                return null;
            };

            // Extract webhook information from headers
            $webhookId = $findHeader('X-WC-Webhook-ID');
            $topic = $findHeader('X-WC-Webhook-Topic');
            $resource = $findHeader('X-WC-Webhook-Resource');
            $event = $findHeader('X-WC-Webhook-Event');
            $signature = $findHeader('X-WC-Webhook-Signature');
            $deliveryId = $findHeader('X-WC-Webhook-Delivery-ID');

            if (!$topic || !$resource || !$event) {
                error_log("Missing webhook headers. Received: " . json_encode(array_keys($headers)));

                return [
                    'success' => false,
                    'message' => 'Missing required webhook headers'
                ];
            }

            // Decode payload
            $data = json_decode($payload, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'success' => false,
                    'message' => 'Invalid JSON payload'
                ];
            }

            // Try to find the webhook configuration
            $webhook = null;
            $signatureValid = false;
            $userId = null;
            $apiId = null;

            if ($webhookId) {
                // Search for webhook in all API configurations
                // We need a connection for WooCommerceAPI, use the one from getMasterConnection()
                // Since we are in a service, we can grab it again or pass it.
                // For simplicity here, we'll grab it.
                $conn = getMasterConnection();
                $apiModel = new WooCommerceAPI($conn);
                $allApis = $apiModel->getAllForAllUsers();

                error_log("Webhook Debug - Searching for Webhook ID: $webhookId among " . count($allApis) . " APIs");

                foreach ($allApis as $api) {
                    $webhookModel = new WooCommerceWebhook($api['user_id']);
                    $foundWebhook = $webhookModel->findByWooCommerceId($api['id'], (int)$webhookId);

                    if ($foundWebhook) {
                        error_log("Webhook Debug - Found webhook in DB for User ID: " . $api['user_id']);
                        $webhook = $foundWebhook;
                        $userId = $api['user_id'];
                        $apiId = $api['id'];

                        // Validate signature if we have the secret
                        if ($signature && $webhook['secret']) {
                            $signatureValid = $this->validateSignature($payload, $signature, $webhook['secret']);
                            error_log("Webhook Debug - Signature valid: " . ($signatureValid ? 'Yes' : 'No'));
                        } else {
                            error_log("Webhook Debug - No signature or secret found");
                        }
                        break;
                    }
                }

                if (!$webhook) {
                    error_log("Webhook Debug - Webhook ID $webhookId NOT found in local database. This webhook may need to be registered via the WooCommerce settings page.");
                }
            } else {
                error_log("Webhook Debug - No Webhook ID in headers. Webhook may be a test ping or headers may not be properly forwarded.");
            }

            // Log the webhook
            error_log("Webhook Debug - Logging webhook with User ID: " . ($userId ?? 'NULL (will default to 1)') . ", API ID: " . ($apiId ?? 'NULL'));
            $logId = $this->webhookLogModel->create([
                'user_id' => $userId ?? 1, // Default to admin if not found
                'woocommerce_api_id' => $apiId,
                'webhook_id' => $webhookId,
                'topic' => $topic,
                'resource' => $resource,
                'event' => $event,
                'payload' => $payload,
                'signature' => $signature,
                'signature_valid' => $signatureValid ? 1 : 0,
                'status' => 'pending'
            ]);

            // If signature validation failed, reject the webhook
            if ($signature && $webhook && !$signatureValid) {
                $this->webhookLogModel->updateStatus($logId, 'failed', 'Invalid signature');
                return [
                    'success' => false,
                    'message' => 'Invalid webhook signature'
                ];
            }

            // Process based on resource type
            $result = $this->processWebhookData($resource, $event, $data, $userId, $apiId);

            // Update log status
            if ($result['success']) {
                $this->webhookLogModel->updateStatus($logId, 'processed');
            } else {
                $this->webhookLogModel->updateStatus($logId, 'failed', $result['message'] ?? 'Processing failed');
            }

            return $result;
        } catch (\Exception $e) {
            error_log("Webhook processing error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Internal server error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process webhook data based on resource type
     */
    private function processWebhookData(string $resource, string $event, array $data, ?int $userId, ?int $apiId): array
    {
        if (!$userId) {
            error_log("Webhook Error - No user context found. Cannot process webhook.");
            return [
                'success' => false,
                'message' => 'Webhook logged but no user context found - webhook may not be registered in database'
            ];
        }

        // Only process product webhooks for now
        if ($resource !== 'product') {
            return [
                'success' => true,
                'message' => "Resource type '{$resource}' is logged but not processed"
            ];
        }

        // We already have $this->productModel initialized with connection
        $productModel = $this->productModel;

        switch ($event) {
            case 'created':
            case 'updated':
                return $this->syncProductFromWooCommerce($data, $productModel, $event, $userId);

            case 'deleted':
                return $this->deleteProductFromWooCommerce($data, $productModel, $userId);

            case 'restored':
                return $this->syncProductFromWooCommerce($data, $productModel, 'restored', $userId);

            default:
                return [
                    'success' => true,
                    'message' => "Event '{$event}' is logged but not processed"
                ];
        }
    }

    /**
     * Sync product from WooCommerce to local database
     */
    private function syncProductFromWooCommerce(array $wooProduct, Product $productModel, string $event, int $userId): array
    {
        try {
            // Map WooCommerce data to local format
            $mappedData = $this->mapWooCommerceProduct($wooProduct);
            $sku = $mappedData['sku'] ?? null;

            error_log("Webhook Debug - Syncing Product. SKU: " . ($sku ?? 'NULL'));
            error_log("Webhook Debug - Mapped Data: " . json_encode($mappedData));

            if (!$sku) {
                // Try to find by ID if SKU is missing? Or just create?
                // For now, require SKU as it's our main identifier
                // But wait, createFromWooCommerce generates a SKU if missing.
            }

            // Check if product already exists by SKU
            $existingProduct = null;
            if ($sku) {
                $existingProduct = $productModel->getProductBySku($userId, $sku);
            }

            if ($existingProduct) {
                error_log("Webhook Debug - Found existing product ID: " . $existingProduct['id']);
                // Update existing product
                $result = $productModel->updateFromWooCommerce($userId, $existingProduct['id'], $mappedData);
                error_log("Webhook Debug - Update Result: " . json_encode($result));
                return [
                    'success' => $result['success'],
                    'message' => $result['message'] ?? "Product updated from WooCommerce"
                ];
            } else {
                error_log("Webhook Debug - Creating new product");
                // Create new product
                $result = $productModel->createFromWooCommerce($userId, $mappedData);
                error_log("Webhook Debug - Create Result: " . json_encode($result));
                return [
                    'success' => $result['success'],
                    'message' => $result['message'] ?? "Product created from WooCommerce"
                ];
            }
        } catch (\Exception $e) {
            error_log("Error syncing product from WooCommerce: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to sync product: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Delete product from local database
     */
    private function deleteProductFromWooCommerce(array $wooProduct, Product $productModel, int $userId): array
    {
        try {
            error_log("Webhook Debug - Delete Product Data: " . json_encode($wooProduct));

            $woocommerceProductId = $wooProduct['id'] ?? null;
            $sku = $wooProduct['sku'] ?? null;

            if (!$woocommerceProductId && !$sku) {
                error_log("Webhook Debug - No WooCommerce product ID or SKU in delete webhook");
                return [
                    'success' => false,
                    'message' => 'Delete webhook missing both product ID and SKU'
                ];
            }

            $existingProduct = null;

            // First try to find by WooCommerce product ID
            if ($woocommerceProductId) {
                $existingProduct = $productModel->getProductByWooCommerceId($userId, $woocommerceProductId);
                error_log("Webhook Debug - Looking for WooCommerce ID: $woocommerceProductId - " . ($existingProduct ? 'Found' : 'Not found'));
            }

            // Fallback to SKU if we have it and didn't find by ID
            if (!$existingProduct && $sku) {
                $existingProduct = $productModel->getProductBySku($userId, $sku);
                error_log("Webhook Debug - Looking for SKU: $sku - " . ($existingProduct ? 'Found' : 'Not found'));
            }

            if ($existingProduct) {
                $productModel->deleteProduct($userId, $existingProduct['id']);
                error_log("Webhook Debug - Product deleted successfully: ID " . $existingProduct['id']);
                return [
                    'success' => true,
                    'message' => "Product deleted from inventory"
                ];
            }

            error_log("Webhook Debug - Product not found in inventory (WC ID: $woocommerceProductId, SKU: $sku)");
            return [
                'success' => true,
                'message' => "Product not found in local database (may have been already deleted)"
            ];
        } catch (\Exception $e) {
            error_log("Error deleting product from WooCommerce webhook: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to delete product: ' . $e->getMessage()
            ];
        }
    }
    private function mapWooCommerceProduct(array $wooProduct): array
    {
        // Helper to convert empty strings to null for numeric fields
        $toNumericOrNull = function ($value) {
            if ($value === '' || $value === null) {
                return null;
            }
            return $value;
        };

        $data = [
            'woocommerce_product_id' => $wooProduct['id'] ?? null,
            'name' => $wooProduct['name'] ?? '',
            'sku' => $wooProduct['sku'] ?? '',
            'description' => $wooProduct['description'] ?? '',
            'short_description' => $wooProduct['short_description'] ?? '',
            'price' => !empty($wooProduct['regular_price']) ? $wooProduct['regular_price'] : '0.00',
            'sale_price' => $toNumericOrNull($wooProduct['sale_price'] ?? null),
            'stock' => $wooProduct['stock_quantity'] ?? 0,
            'low_stock_amount' => $toNumericOrNull($wooProduct['low_stock_amount'] ?? null),
            'status' => $this->mapStatus($wooProduct['status'] ?? 'draft'),
            'product_type' => $wooProduct['type'] ?? 'simple',
            'featured' => isset($wooProduct['featured']) ? (int)$wooProduct['featured'] : 0,
            'tax_status' => $wooProduct['tax_status'] ?? 'taxable',
            'tax_class' => $wooProduct['tax_class'] ?? '',
            'weight' => $toNumericOrNull($wooProduct['weight'] ?? null),
            'length' => $toNumericOrNull($wooProduct['dimensions']['length'] ?? null),
            'width' => $toNumericOrNull($wooProduct['dimensions']['width'] ?? null),
            'height' => $toNumericOrNull($wooProduct['dimensions']['height'] ?? null),
            'shipping_class' => $wooProduct['shipping_class'] ?? '',
            'reviews_allowed' => isset($wooProduct['reviews_allowed']) ? (int)$wooProduct['reviews_allowed'] : 1,
            'sold_individually' => isset($wooProduct['sold_individually']) ? (int)$wooProduct['sold_individually'] : 0,
            'purchase_note' => $wooProduct['purchase_note'] ?? '',
            'backorders' => $wooProduct['backorders'] ?? 'no',
        ];

        // Handle dates
        if (!empty($wooProduct['date_on_sale_from'])) {
            $data['sale_date_from'] = date('Y-m-d H:i:s', strtotime($wooProduct['date_on_sale_from']));
        }
        if (!empty($wooProduct['date_on_sale_to'])) {
            $data['sale_date_to'] = date('Y-m-d H:i:s', strtotime($wooProduct['date_on_sale_to']));
        }

        // Handle images
        if (!empty($wooProduct['images']) && is_array($wooProduct['images'])) {
            $images = [];
            foreach ($wooProduct['images'] as $index => $image) {
                if ($index === 0) {
                    // First image is the main image (store URL only, actual download would need separate handling)
                    $data['image'] = $image['src'] ?? '';
                } else {
                    $images[] = $image['src'] ?? '';
                }
            }
            if (!empty($images)) {
                $data['gallery_images'] = json_encode($images);
            }
        }

        // Handle tags
        if (!empty($wooProduct['tags']) && is_array($wooProduct['tags'])) {
            $tags = array_map(function ($tag) {
                return $tag['name'] ?? '';
            }, $wooProduct['tags']);
            $data['tags'] = implode(',', array_filter($tags));
        }

        return $data;
    }

    /**
     * Map WooCommerce status to local status
     */
    private function mapStatus(string $wooStatus): string
    {
        $statusMap = [
            'publish' => 'active',
            'draft' => 'inactive',
            'pending' => 'inactive',
            'private' => 'inactive'
        ];

        return $statusMap[$wooStatus] ?? 'inactive';
    }
}
