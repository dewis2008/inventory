<?php

namespace App\Services;

use App\Models\WebhookLog;
use App\Models\WooCommerceWebhook;
use App\Models\Product;
use App\Models\WooCommerceAPI;
use App\Models\ProductAttribute;
use App\Services\WooCommerceService;

class WebhookService
{
    private $webhookLogModel;
    private $webhookModel;
    private $productModel;
    private $attributeModel;
    private $conn;

    public function __construct($userId = null)
    {
        require_once __DIR__ . '/../../config/database.php';
        $this->conn = getMasterConnection();

        $this->webhookLogModel = new WebhookLog($userId);
        $this->webhookModel = new WooCommerceWebhook($userId);
        $this->productModel = new Product($this->conn);
        $this->attributeModel = new ProductAttribute($this->conn);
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
            // Check if this webhook should be ignored (triggered by our own app update)
            if ($this->shouldIgnoreWebhook($payload)) {
                error_log("Webhook Debug - Ignoring webhook triggered by app update");
                return [
                    'success' => true,
                    'message' => 'Webhook ignored - triggered by app update (one-way sync from shop only)'
                ];
            }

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
            // Handle product variation webhooks separately
            // Variations have parent_id set and type is 'variation'
            if (isset($wooProduct['parent_id']) && $wooProduct['parent_id'] > 0) {
                error_log("Webhook Debug - Processing product variation webhook (ID: " . ($wooProduct['id'] ?? 'unknown') . ", Parent: " . $wooProduct['parent_id'] . ")");
                return $this->syncVariationFromWooCommerce($wooProduct, $productModel, $event, $userId);
            }

            // Get WooCommerceService for image downloading
            $wooService = $this->getWooCommerceService($userId);

            // Map WooCommerce data to local format
            $mappedData = $this->mapWooCommerceProduct($wooProduct, $wooService);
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

                // If variable product, sync attributes and variations
                if ($mappedData['product_type'] === 'variable') {
                    $this->syncVariableProductData($existingProduct['id'], $wooProduct, $userId);
                }

                return [
                    'success' => $result['success'],
                    'message' => $result['message'] ?? "Product updated from WooCommerce"
                ];
            } else {
                error_log("Webhook Debug - Creating new product");
                // Create new product
                $result = $productModel->createFromWooCommerce($userId, $mappedData);
                error_log("Webhook Debug - Create Result: " . json_encode($result));

                // If variable product and creation was successful, sync attributes and variations
                if ($result['success'] && $mappedData['product_type'] === 'variable' && isset($result['product_id'])) {
                    $this->syncVariableProductData($result['product_id'], $wooProduct, $userId);
                }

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
            // Handle product variation delete webhooks separately
            if (isset($wooProduct['parent_id']) && $wooProduct['parent_id'] > 0) {
                error_log("Webhook Debug - Processing variation delete webhook (ID: " . ($wooProduct['id'] ?? 'unknown') . ", Parent: " . $wooProduct['parent_id'] . ")");
                return $this->deleteVariationFromWooCommerce($wooProduct, $userId);
            }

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
    private function mapWooCommerceProduct(array $wooProduct, ?WooCommerceService $wooService = null): array
    {
        // Helper to convert empty strings to null for numeric fields
        $toNumericOrNull = function ($value) {
            if ($value === '' || $value === null) {
                return null;
            }
            return $value;
        };

        // Get stock status from WooCommerce
        $stockStatus = $wooProduct['stock_status'] ?? 'instock';

        // Only import stock_quantity if stock_status is NOT outofstock
        // When outofstock, we keep the existing local stock (because the 0 in WooCommerce is just for display)
        $stock = null; // null means "don't update this field"
        if ($stockStatus !== 'outofstock') {
            $stock = $wooProduct['stock_quantity'] ?? 0;
        }

        $data = [
            'woocommerce_product_id' => $wooProduct['id'] ?? null,
            'name' => $wooProduct['name'] ?? '',
            'sku' => $wooProduct['sku'] ?? '',
            'description' => strip_tags($wooProduct['description'] ?? ''),
            'short_description' => strip_tags($wooProduct['short_description'] ?? ''),
            'price' => !empty($wooProduct['regular_price']) ? $wooProduct['regular_price'] : '0.00',
            'sale_price' => $toNumericOrNull($wooProduct['sale_price'] ?? null),
            'stock' => $stock,
            'stock_status' => $stockStatus,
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

        // Handle images - download them locally if WooCommerceService is available
        if (!empty($wooProduct['images']) && is_array($wooProduct['images'])) {
            $productName = $wooProduct['name'] ?? 'product';
            $images = [];
            foreach ($wooProduct['images'] as $index => $image) {
                if ($index === 0) {
                    // First image is the main image - download it locally
                    if ($wooService && !empty($image['src'])) {
                        $downloadedPath = $wooService->downloadImageFromWooCommerce($image['src'], $productName);
                        $data['image'] = $downloadedPath ?? $image['src'];
                        error_log("Webhook Debug - Downloaded main image: " . ($downloadedPath ?? 'FAILED'));
                    } else {
                        $data['image'] = $image['src'] ?? '';
                    }
                } else {
                    // Gallery images - download them locally if possible
                    if ($wooService && !empty($image['src'])) {
                        $downloadedPath = $wooService->downloadImageFromWooCommerce($image['src'], $productName . '-gallery-' . $index);
                        $images[] = $downloadedPath ?? $image['src'];
                    } else {
                        $images[] = $image['src'] ?? '';
                    }
                }
            }
            if (!empty($images)) {
                $data['gallery_images'] = json_encode($images);
            }
        } elseif (isset($wooProduct['images']) && empty($wooProduct['images'])) {
            // If images array exists but is empty, explicitly clear the main image
            // But don't clear it if images key doesn't exist (partial update)
            $data['image'] = '';
            $data['gallery_images'] = json_encode([]);
        }

        // Handle tags
        if (!empty($wooProduct['tags']) && is_array($wooProduct['tags'])) {
            $tags = array_map(function ($tag) {
                return $tag['name'] ?? '';
            }, $wooProduct['tags']);
            $data['tags'] = implode(',', array_filter($tags));
        }

        // Extract brand from meta_data
        if (!empty($wooProduct['meta_data']) && is_array($wooProduct['meta_data'])) {
            foreach ($wooProduct['meta_data'] as $meta) {
                if (isset($meta['key']) && $meta['key'] === '_brand') {
                    $data['brand'] = $meta['value'] ?? null;
                    error_log("Webhook Debug - Extracted brand from meta_data: " . $data['brand']);
                    break;
                }
            }
        }

        return $data;
    }

    /**
     * Map WooCommerce status to local status
     */
    private function mapStatus(string $wooStatus): string
    {
        $statusMap = [
            'publish' => 'published',
            'draft' => 'draft',
            'pending' => 'pending',
            'private' => 'private'
        ];

        return $statusMap[$wooStatus] ?? 'draft';
    }

    /**
     * Get WooCommerceService instance for downloading images
     */
    private function getWooCommerceService(int $userId): ?WooCommerceService
    {
        try {
            // Get WooCommerce API credentials for this user
            $apiModel = new WooCommerceAPI($this->conn, $userId);
            $apiConfigs = $apiModel->getAll(true); // Get active APIs only

            if (empty($apiConfigs)) {
                error_log("Webhook Debug - No active WooCommerce API config found for user: $userId");
                return null;
            }

            // Use the first active API configuration
            $apiConfig = $apiConfigs[0];

            // Instantiate WooCommerceService for image downloading
            $enableImageSync = !empty($apiConfig['app_password']);
            $wooService = new WooCommerceService(
                $apiConfig['store_url'],
                $apiConfig['consumer_key'],
                $apiConfig['consumer_secret'],
                $apiConfig['app_password'],
                $enableImageSync,
                $apiConfig['app_username'] ?? null,
                $this->conn
            );

            return $wooService;
        } catch (\Exception $e) {
            error_log("Webhook Debug - Failed to create WooCommerceService: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Sync variable product attributes and variations from WooCommerce
     */
    public function syncVariableProductData(int $productId, array $wooProduct, int $userId): void
    {
        try {
            error_log("Webhook Debug - Syncing variable product data for product ID: $productId");

            // First, delete existing attributes and variations for this product
            $this->attributeModel->deleteProductAttributes($productId);
            $this->attributeModel->deleteProductVariations($productId);

            // Process attributes
            if (!empty($wooProduct['attributes']) && is_array($wooProduct['attributes'])) {
                error_log("Webhook Debug - Processing " . count($wooProduct['attributes']) . " attributes");

                foreach ($wooProduct['attributes'] as $wooAttr) {
                    $attributeName = $wooAttr['name'] ?? '';
                    $attributeOptions = $wooAttr['options'] ?? [];
                    $isVariation = $wooAttr['variation'] ?? false;
                    $isVisible = $wooAttr['visible'] ?? true;
                    $position = $wooAttr['position'] ?? 0;

                    if (empty($attributeName)) {
                        continue;
                    }

                    error_log("Webhook Debug - Processing attribute: $attributeName");

                    // Get or create the attribute
                    $attribute = $this->attributeModel->getOrCreateAttribute($userId, $attributeName);

                    if (!$attribute) {
                        error_log("Webhook Debug - Failed to get/create attribute: $attributeName");
                        continue;
                    }

                    // Create attribute terms for the options
                    $termIds = [];
                    if (!empty($attributeOptions) && is_array($attributeOptions)) {
                        $termIds = $this->attributeModel->createAttributeTerms($attribute['id'], $attributeOptions);
                        error_log("Webhook Debug - Created " . count($termIds) . " terms for attribute: $attributeName");
                    }

                    // Link attribute to product
                    $productAttributeId = $this->attributeModel->linkAttributeToProduct($productId, $attribute['id'], [
                        'name' => $attributeName,
                        'position' => $position,
                        'is_visible' => $isVisible ? 1 : 0,
                        'is_variation' => $isVariation ? 1 : 0
                    ]);

                    // Link the terms to the product-attribute relationship
                    if (!empty($termIds)) {
                        $this->attributeModel->linkTermsToProductAttribute($productAttributeId, $termIds);
                    }
                }
            }

            // Now fetch and sync variations from WooCommerce API
            $this->syncVariationsFromWooCommerce($productId, $wooProduct['id'], $userId);
        } catch (\Exception $e) {
            error_log("Error syncing variable product data: " . $e->getMessage());
        }
    }

    /**
     * Fetch and sync variations from WooCommerce API
     */
    private function syncVariationsFromWooCommerce(int $productId, int $wooProductId, int $userId): void
    {
        try {
            // Get WooCommerce API credentials for this user
            $apiModel = new WooCommerceAPI($this->conn, $userId);
            $apiConfigs = $apiModel->getAll(true); // Get active APIs only

            if (empty($apiConfigs)) {
                error_log("Webhook Debug - No active WooCommerce API config found for user: $userId");
                return;
            }

            // Use the first active API configuration
            $apiConfig = $apiConfigs[0];

            // Instantiate WooCommerceService for image downloading
            $enableImageSync = !empty($apiConfig['app_password']);
            $wooService = new WooCommerceService(
                $apiConfig['store_url'],
                $apiConfig['consumer_key'],
                $apiConfig['consumer_secret'],
                $apiConfig['app_password'],
                $enableImageSync,
                $apiConfig['app_username'] ?? null,
                $this->conn
            );

            // Fetch variations from WooCommerce
            $url = rtrim($apiConfig['store_url'], '/') . "/wp-json/wc/v3/products/{$wooProductId}/variations";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            // Use App Password authentication if available, otherwise fall back to consumer key/secret
            if (!empty($apiConfig['app_password']) && !empty($apiConfig['app_username'])) {
                error_log("Webhook Debug - Using App Password authentication");
                curl_setopt($ch, CURLOPT_USERPWD, $apiConfig['app_username'] . ':' . $apiConfig['app_password']);
            } else {
                error_log("Webhook Debug - Using Consumer Key authentication");
                curl_setopt($ch, CURLOPT_USERPWD, $apiConfig['consumer_key'] . ':' . $apiConfig['consumer_secret']);
            }

            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            if ($curlError) {
                error_log("Webhook Debug - CURL Error: $curlError");
                return;
            }

            if ($httpCode !== 200) {
                error_log("Webhook Debug - Failed to fetch variations from WooCommerce. HTTP Code: $httpCode, Response: " . substr($response, 0, 500));
                return;
            }

            error_log("Webhook Debug - Successfully fetched variations. Response length: " . strlen($response));
            $variations = json_decode($response, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("Webhook Debug - JSON decode error: " . json_last_error_msg());
                return;
            }

            if (!is_array($variations) || empty($variations)) {
                error_log("Webhook Debug - No variations found or invalid response. Response: " . substr($response, 0, 500));
                return;
            }

            error_log("Webhook Debug - Processing " . count($variations) . " variations");

            foreach ($variations as $wooVariation) {
                $this->syncSingleVariation($productId, $wooVariation, $userId, $wooService);
            }

            // Clean up any duplicate variations that might have been created
            error_log("Webhook Debug - Checking for duplicate variations");
            $cleanupResult = $this->attributeModel->removeDuplicateVariations($productId, $userId);
            if ($cleanupResult['removed'] > 0) {
                error_log("Webhook Debug - " . $cleanupResult['message']);
            }
        } catch (\Exception $e) {
            error_log("Error fetching variations from WooCommerce: " . $e->getMessage());
        }
    }

    /**
     * Convert empty strings to null for numeric fields
     */
    private function toNumericOrNull($value)
    {
        if ($value === '' || $value === null) {
            return null;
        }
        return $value;
    }

    /**
     * Sync a single variation from WooCommerce
     */
    private function syncSingleVariation(int $productId, array $wooVariation, int $userId, ?WooCommerceService $wooService = null): void
    {
        try {
            $wooVariationId = $wooVariation['id'] ?? null;

            // Check if this variation already exists in local database
            $existingVariation = null;
            if ($wooVariationId) {
                $existingVariation = $this->attributeModel->getVariationByWooCommerceId($wooVariationId, $productId);
            }

            $imagePath = null;
            // Only update image if WooCommerce has a valid image
            if ($wooService && !empty($wooVariation['image']['src'])) {
                $imagePath = $wooService->downloadImageFromWooCommerce($wooVariation['image']['src'], 'variation-' . ($wooVariation['sku'] ?? $wooVariation['id']));
            } elseif (!empty($wooVariation['image']['src'])) {
                $imagePath = $wooVariation['image']['src'];
            } elseif ($existingVariation && !empty($existingVariation['image'])) {
                // Preserve existing image if WooCommerce doesn't have one
                $imagePath = $existingVariation['image'];
                error_log("Webhook Debug - Preserving existing variation image: " . $imagePath);
            }

            $variationData = [
                'woocommerce_variation_id' => $wooVariationId,
                'sku' => $wooVariation['sku'] ?? null,
                'regular_price' => $wooVariation['regular_price'] ?? 0,
                'sale_price' => $this->toNumericOrNull($wooVariation['sale_price'] ?? null),
                'stock_quantity' => $wooVariation['stock_quantity'] ?? 0,
                'stock_status' => $wooVariation['stock_status'] ?? 'instock',
                'manage_stock' => isset($wooVariation['manage_stock']) ? (int)$wooVariation['manage_stock'] : 1,
                'backorders' => $wooVariation['backorders'] ?? 'no',
                'low_stock_amount' => $this->toNumericOrNull($wooVariation['low_stock_amount'] ?? null),
                'enable_low_stock_alert' => !empty($wooVariation['enable_low_stock_alert']) ? 1 : 0,
                'weight' => $this->toNumericOrNull($wooVariation['weight'] ?? null),
                'length' => $this->toNumericOrNull($wooVariation['dimensions']['length'] ?? null),
                'width' => $this->toNumericOrNull($wooVariation['dimensions']['width'] ?? null),
                'height' => $this->toNumericOrNull($wooVariation['dimensions']['height'] ?? null),
                'shipping_class' => $wooVariation['shipping_class'] ?? null,
                'image' => $imagePath,
                'description' => strip_tags($wooVariation['description'] ?? ''),
                'enabled' => isset($wooVariation['status']) && $wooVariation['status'] === 'publish' ? 1 : 0
            ];

            // Handle sale dates
            if (!empty($wooVariation['date_on_sale_from'])) {
                $variationData['sale_date_from'] = date('Y-m-d H:i:s', strtotime($wooVariation['date_on_sale_from']));
            }
            if (!empty($wooVariation['date_on_sale_to'])) {
                $variationData['sale_date_to'] = date('Y-m-d H:i:s', strtotime($wooVariation['date_on_sale_to']));
            }

            // Update or create the variation
            if ($existingVariation) {
                // Update existing variation
                error_log("Webhook Debug - Updating existing variation ID: " . $existingVariation['id'] . " (WooCommerce ID: $wooVariationId)");
                $variationId = $existingVariation['id'];
                $this->attributeModel->updateVariation($variationId, $variationData);
            } else {
                // Create new variation
                error_log("Webhook Debug - Creating new variation (WooCommerce ID: $wooVariationId)");
                $variationId = $this->attributeModel->createVariation($productId, $variationData);
            }

            if (!$variationId) {
                error_log("Webhook Debug - Failed to create variation");
                return;
            }

            error_log("Webhook Debug - Created variation ID: $variationId");

            // Set variation attributes
            if (!empty($wooVariation['attributes']) && is_array($wooVariation['attributes'])) {
                $variationAttributes = [];

                foreach ($wooVariation['attributes'] as $wooAttr) {
                    $attributeName = $wooAttr['name'] ?? '';
                    $attributeValue = $wooAttr['option'] ?? '';

                    if (empty($attributeName) || empty($attributeValue)) {
                        continue;
                    }

                    // Get the attribute
                    $attribute = $this->attributeModel->getAttributeByName($userId, $attributeName);

                    if (!$attribute) {
                        error_log("Webhook Debug - Attribute not found: $attributeName");
                        continue;
                    }

                    // Get or create the term
                    $term = $this->attributeModel->getOrCreateAttributeTerm($attribute['id'], $attributeValue, $userId);

                    if (!$term) {
                        error_log("Webhook Debug - Failed to get/create term: $attributeValue");
                        continue;
                    }

                    $variationAttributes[] = [
                        'attribute_id' => $attribute['id'],
                        'term_id' => $term['id'],
                        'value' => $attributeValue
                    ];
                }

                // Save variation attributes
                if (!empty($variationAttributes)) {
                    $this->attributeModel->updateVariationAttributes($variationId, $variationAttributes);
                    error_log("Webhook Debug - Set " . count($variationAttributes) . " attributes for variation");
                }
            }
        } catch (\Exception $e) {
            error_log("Error syncing single variation: " . $e->getMessage());
        }
    }

    /**
     * Sync individual variation webhook from WooCommerce to local database
     */
    private function syncVariationFromWooCommerce(array $wooVariation, Product $productModel, string $event, int $userId): array
    {
        try {
            $parentId = $wooVariation['parent_id'] ?? null;
            $variationId = $wooVariation['id'] ?? null;

            if (!$parentId || !$variationId) {
                error_log("Webhook Debug - Invalid variation webhook: missing parent_id or variation id");
                return [
                    'success' => false,
                    'message' => 'Invalid variation webhook data'
                ];
            }

            // Find the local parent product by WooCommerce product ID
            $parentProduct = $productModel->getProductByWooCommerceId($userId, $parentId);

            if (!$parentProduct) {
                error_log("Webhook Debug - Parent product not found for variation. WooCommerce Parent ID: $parentId");
                return [
                    'success' => false,
                    'message' => 'Parent product not found in local database'
                ];
            }

            $localProductId = $parentProduct['id'];
            error_log("Webhook Debug - Found parent product. Local ID: $localProductId, WooCommerce ID: $parentId");

            // Get WooCommerce API credentials for image downloading
            $apiModel = new WooCommerceAPI($this->conn, $userId);
            $apiConfigs = $apiModel->getAll(true);

            $wooService = null;
            if (!empty($apiConfigs)) {
                $apiConfig = $apiConfigs[0];
                $enableImageSync = !empty($apiConfig['app_password']);
                $wooService = new WooCommerceService(
                    $apiConfig['store_url'],
                    $apiConfig['consumer_key'],
                    $apiConfig['consumer_secret'],
                    $apiConfig['app_password'],
                    $enableImageSync,
                    $apiConfig['app_username'] ?? null,
                    $this->conn,
                    $userId
                );
            }

            // Process the variation using the existing syncSingleVariation method
            $this->syncSingleVariation($localProductId, $wooVariation, $userId, $wooService);

            error_log("Webhook Debug - Variation updated successfully. Variation ID: $variationId");

            return [
                'success' => true,
                'message' => "Variation updated from WooCommerce (ID: $variationId)"
            ];
        } catch (\Exception $e) {
            error_log("Webhook Debug - Error syncing variation from webhook: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to sync variation: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Delete individual variation from local database via webhook
     */
    private function deleteVariationFromWooCommerce(array $wooVariation, int $userId): array
    {
        try {
            $variationId = $wooVariation['id'] ?? null;

            if (!$variationId) {
                error_log("Webhook Debug - Invalid variation delete webhook: missing variation id");
                return [
                    'success' => false,
                    'message' => 'Invalid variation delete webhook data'
                ];
            }

            // Find and delete the variation by WooCommerce variation ID
            $deleted = $this->attributeModel->deleteVariationByWooCommerceId($variationId, $userId);

            if ($deleted) {
                error_log("Webhook Debug - Variation deleted successfully. WooCommerce Variation ID: $variationId");
                return [
                    'success' => true,
                    'message' => "Variation deleted from inventory (ID: $variationId)"
                ];
            }

            error_log("Webhook Debug - Variation not found in local database. WooCommerce Variation ID: $variationId");
            return [
                'success' => true,
                'message' => "Variation not found in local database (may have been already deleted)"
            ];
        } catch (\Exception $e) {
            error_log("Webhook Debug - Error deleting variation: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to delete variation: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Check if webhook should be ignored based on recent app updates
     * This prevents circular sync loops - webhooks should only sync FROM shop TO app, not the reverse
     */
    private function shouldIgnoreWebhook(string $payload): bool
    {
        // Decode payload to get product/variation ID
        $data = json_decode($payload, true);
        if (!$data || !isset($data['id'])) {
            return false;
        }

        $resourceId = $data['id'];
        $resourceType = isset($data['parent_id']) && $data['parent_id'] > 0 ? 'variation' : 'product';

        // Check if this resource was recently updated from the app
        // We use a cache file to track recent app updates
        $cacheDir = __DIR__ . '/../../storage/cache';
        $cacheFile = $cacheDir . '/woo_app_updates.json';

        if (!file_exists($cacheFile)) {
            return false;
        }

        $recentUpdates = json_decode(file_get_contents($cacheFile), true);
        if (!$recentUpdates || !is_array($recentUpdates)) {
            return false;
        }

        $key = "{$resourceType}_{$resourceId}";

        // Check if this resource was updated from app in the last 10 seconds
        if (isset($recentUpdates[$key])) {
            $updateTime = $recentUpdates[$key];
            $timeDiff = time() - $updateTime;

            if ($timeDiff < 10) {
                error_log("Webhook Debug - Resource $key was updated from app $timeDiff seconds ago - ignoring webhook");
                return true;
            }

            // Clean up old entry
            unset($recentUpdates[$key]);
        }

        // Clean up entries older than 30 seconds
        foreach ($recentUpdates as $k => $timestamp) {
            if (time() - $timestamp > 30) {
                unset($recentUpdates[$k]);
            }
        }

        // Save cleaned up cache
        @file_put_contents($cacheFile, json_encode($recentUpdates));

        return false;
    }

    /**
     * Mark a resource as updated from the app (to prevent webhook processing)
     */
    public static function markAppUpdate(string $resourceType, int $resourceId): void
    {
        // Use a writable directory for cache file
        $cacheDir = __DIR__ . '/../../storage/cache';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }

        $cacheFile = $cacheDir . '/woo_app_updates.json';

        $recentUpdates = [];
        if (file_exists($cacheFile)) {
            $recentUpdates = json_decode(file_get_contents($cacheFile), true) ?: [];
        }

        $key = "{$resourceType}_{$resourceId}";
        $recentUpdates[$key] = time();

        error_log("Webhook Debug - Marking $key as app update to prevent webhook processing");

        // Use @ to suppress warnings, check result instead
        if (@file_put_contents($cacheFile, json_encode($recentUpdates)) === false) {
            error_log("Webhook Debug - WARNING: Could not write to cache file: $cacheFile");
        }
    }
}
