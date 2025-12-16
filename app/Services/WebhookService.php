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
        $this->webhookLogModel = new WebhookLog($userId);
        $this->webhookModel = new WooCommerceWebhook($userId);
        $this->productModel = new Product($userId);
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
            // Extract webhook information from headers
            $webhookId = $headers['X-WC-Webhook-ID'] ?? null;
            $topic = $headers['X-WC-Webhook-Topic'] ?? null;
            $resource = $headers['X-WC-Webhook-Resource'] ?? null;
            $event = $headers['X-WC-Webhook-Event'] ?? null;
            $signature = $headers['X-WC-Webhook-Signature'] ?? null;
            $deliveryId = $headers['X-WC-Webhook-Delivery-ID'] ?? null;

            if (!$topic || !$resource || !$event) {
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
                $apiModel = new WooCommerceAPI();
                $allApis = $apiModel->getAllForAllUsers();

                foreach ($allApis as $api) {
                    $webhookModel = new WooCommerceWebhook($api['user_id']);
                    $foundWebhook = $webhookModel->findByWooCommerceId($api['id'], (int)$webhookId);

                    if ($foundWebhook) {
                        $webhook = $foundWebhook;
                        $userId = $api['user_id'];
                        $apiId = $api['id'];

                        // Validate signature if we have the secret
                        if ($signature && $webhook['secret']) {
                            $signatureValid = $this->validateSignature($payload, $signature, $webhook['secret']);
                        }
                        break;
                    }
                }
            }

            // Log the webhook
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
            return [
                'success' => true,
                'message' => 'Webhook logged but no user context found'
            ];
        }

        // Only process product webhooks for now
        if ($resource !== 'product') {
            return [
                'success' => true,
                'message' => "Resource type '{$resource}' is logged but not processed"
            ];
        }

        $productModel = new Product($userId);

        switch ($event) {
            case 'created':
            case 'updated':
                return $this->syncProductFromWooCommerce($data, $productModel, $event);

            case 'deleted':
                return $this->deleteProductFromWooCommerce($data, $productModel);

            case 'restored':
                return $this->syncProductFromWooCommerce($data, $productModel, 'restored');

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
    private function syncProductFromWooCommerce(array $wooProduct, Product $productModel, string $event): array
    {
        try {
            // Map WooCommerce product data to local format
            $productData = $this->mapWooCommerceProduct($wooProduct);

            // Check if product already exists by SKU
            $existingProduct = null;
            if (!empty($productData['sku'])) {
                $existingProduct = $productModel->findBySku($productData['sku']);
            }

            if ($existingProduct) {
                // Update existing product
                $productModel->update($existingProduct['id'], $productData);
                return [
                    'success' => true,
                    'message' => "Product '{$productData['name']}' updated from WooCommerce"
                ];
            } else {
                // Create new product
                $productModel->create($productData);
                return [
                    'success' => true,
                    'message' => "Product '{$productData['name']}' created from WooCommerce"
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
    private function deleteProductFromWooCommerce(array $wooProduct, Product $productModel): array
    {
        try {
            $sku = $wooProduct['sku'] ?? null;

            if (!$sku) {
                return [
                    'success' => false,
                    'message' => 'Product SKU not found in webhook data'
                ];
            }

            $existingProduct = $productModel->findBySku($sku);

            if ($existingProduct) {
                $productModel->delete($existingProduct['id']);
                return [
                    'success' => true,
                    'message' => "Product with SKU '{$sku}' deleted"
                ];
            }

            return [
                'success' => true,
                'message' => "Product with SKU '{$sku}' not found in local database"
            ];

        } catch (\Exception $e) {
            error_log("Error deleting product from WooCommerce webhook: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to delete product: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Map WooCommerce product data to local product format
     */
    private function mapWooCommerceProduct(array $wooProduct): array
    {
        $data = [
            'name' => $wooProduct['name'] ?? '',
            'sku' => $wooProduct['sku'] ?? '',
            'description' => $wooProduct['description'] ?? '',
            'short_description' => $wooProduct['short_description'] ?? '',
            'price' => $wooProduct['regular_price'] ?? '0.00',
            'sale_price' => $wooProduct['sale_price'] ?? null,
            'stock' => $wooProduct['stock_quantity'] ?? 0,
            'low_stock_amount' => $wooProduct['low_stock_amount'] ?? null,
            'status' => $this->mapStatus($wooProduct['status'] ?? 'draft'),
            'product_type' => $wooProduct['type'] ?? 'simple',
            'featured' => isset($wooProduct['featured']) ? (int)$wooProduct['featured'] : 0,
            'virtual' => isset($wooProduct['virtual']) ? (int)$wooProduct['virtual'] : 0,
            'tax_status' => $wooProduct['tax_status'] ?? 'taxable',
            'tax_class' => $wooProduct['tax_class'] ?? '',
            'weight' => $wooProduct['weight'] ?? null,
            'length' => $wooProduct['dimensions']['length'] ?? null,
            'width' => $wooProduct['dimensions']['width'] ?? null,
            'height' => $wooProduct['dimensions']['height'] ?? null,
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
            $tags = array_map(function($tag) {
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
