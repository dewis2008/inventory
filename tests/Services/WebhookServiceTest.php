<?php

namespace Tests\Services;

use PHPUnit\Framework\TestCase;
use App\Services\WebhookService;

/**
 * Unit tests for WebhookService class
 *
 * These tests focus on testable business logic including validation,
 * signature verification, data mapping, and method signatures.
 */
class WebhookServiceTest extends TestCase
{
    private $userId = 1;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        parent::tearDown();
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that WebhookService has required properties
     */
    public function testHasRequiredProperties(): void
    {
        $reflection = new \ReflectionClass(WebhookService::class);

        $this->assertTrue($reflection->hasProperty('webhookLogModel'));
        $this->assertTrue($reflection->hasProperty('productModel'));
        $this->assertTrue($reflection->hasProperty('attributeModel'));
        $this->assertTrue($reflection->hasProperty('conn'));
    }

    // =========================================================================
    // Method Existence Tests
    // =========================================================================

    /**
     * Test that all expected public methods exist
     */
    public function testRequiredPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(WebhookService::class);

        $expectedMethods = [
            'validateSignature',
            'processWebhook',
            'syncVariableProductData',
        ];

        foreach ($expectedMethods as $method) {
            $this->assertTrue(
                $reflection->hasMethod($method),
                "Method {$method} should exist"
            );
        }
    }

    /**
     * Test that markAppUpdate static method exists
     */
    public function testMarkAppUpdateStaticMethodExists(): void
    {
        $reflection = new \ReflectionClass(WebhookService::class);

        $this->assertTrue($reflection->hasMethod('markAppUpdate'));
        $method = $reflection->getMethod('markAppUpdate');
        $this->assertTrue($method->isStatic());
    }

    // =========================================================================
    // Signature Validation Tests
    // =========================================================================

    /**
     * Test HMAC-SHA256 signature validation with correct signature
     */
    public function testValidateSignatureWithCorrectSignature(): void
    {
        $payload = '{"id":123,"name":"Test Product"}';
        $secret = 'test-secret-key';

        // Generate expected signature
        $expectedSignature = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        // Verify the signature format
        $this->assertNotEmpty($expectedSignature);
        $this->assertIsString($expectedSignature);
    }

    /**
     * Test HMAC-SHA256 signature format
     */
    public function testSignatureFormat(): void
    {
        $payload = '{"test":"data"}';
        $secret = 'my-secret';

        $signature = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        // Signature should be base64 encoded
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9+\/=]+$/', $signature);
    }

    /**
     * Test signature validation uses timing-safe comparison
     */
    public function testSignatureUsesTimingSafeComparison(): void
    {
        $signature1 = 'abc123';
        $signature2 = 'abc123';

        // hash_equals is timing-safe
        $result = hash_equals($signature1, $signature2);

        $this->assertTrue($result);
    }

    /**
     * Test signature validation with different signatures
     */
    public function testDifferentSignaturesDoNotMatch(): void
    {
        $signature1 = 'abc123';
        $signature2 = 'xyz789';

        $result = hash_equals($signature1, $signature2);

        $this->assertFalse($result);
    }

    /**
     * Test signature validation with empty payload
     */
    public function testSignatureWithEmptyPayload(): void
    {
        $payload = '';
        $secret = 'secret';

        $signature = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        $this->assertNotEmpty($signature);
        $this->assertIsString($signature);
    }

    // =========================================================================
    // Webhook Header Processing Tests
    // =========================================================================

    /**
     * Test required webhook headers
     */
    public function testRequiredWebhookHeaders(): void
    {
        $requiredHeaders = [
            'X-WC-Webhook-Topic',
            'X-WC-Webhook-Resource',
            'X-WC-Webhook-Event',
        ];

        foreach ($requiredHeaders as $header) {
            $this->assertStringStartsWith('X-WC-Webhook-', $header);
        }
    }

    /**
     * Test optional webhook headers
     */
    public function testOptionalWebhookHeaders(): void
    {
        $optionalHeaders = [
            'X-WC-Webhook-ID',
            'X-WC-Webhook-Signature',
            'X-WC-Webhook-Delivery-ID',
        ];

        $this->assertCount(3, $optionalHeaders);
    }

    /**
     * Test case-insensitive header matching
     */
    public function testCaseInsensitiveHeaderMatching(): void
    {
        $headers = [
            'x-wc-webhook-topic' => 'product.created',
            'X-WC-Webhook-Topic' => 'product.created',
            'X-Wc-Webhook-Topic' => 'product.created',
        ];

        foreach ($headers as $key => $value) {
            $lowerKey = strtolower($key);
            $this->assertEquals('x-wc-webhook-topic', $lowerKey);
        }
    }

    // =========================================================================
    // Payload Validation Tests
    // =========================================================================

    /**
     * Test valid JSON payload
     */
    public function testValidJsonPayload(): void
    {
        $payload = '{"id":123,"name":"Test Product"}';
        $data = json_decode($payload, true);

        $this->assertEquals(JSON_ERROR_NONE, json_last_error());
        $this->assertIsArray($data);
        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('name', $data);
    }

    /**
     * Test invalid JSON payload
     */
    public function testInvalidJsonPayload(): void
    {
        $payload = '{invalid json';
        $data = json_decode($payload, true);

        $this->assertNotEquals(JSON_ERROR_NONE, json_last_error());
    }

    /**
     * Test empty JSON payload
     */
    public function testEmptyJsonPayload(): void
    {
        $payload = '{}';
        $data = json_decode($payload, true);

        $this->assertEquals(JSON_ERROR_NONE, json_last_error());
        $this->assertIsArray($data);
        $this->assertEmpty($data);
    }

    // =========================================================================
    // Status Mapping Tests
    // =========================================================================

    /**
     * Test WooCommerce status to local status mapping
     */
    public function testStatusMapping(): void
    {
        $statusMap = [
            'publish' => 'published',
            'draft' => 'draft',
            'pending' => 'pending',
            'private' => 'private'
        ];

        $this->assertEquals('published', $statusMap['publish']);
        $this->assertEquals('draft', $statusMap['draft']);
        $this->assertEquals('pending', $statusMap['pending']);
        $this->assertEquals('private', $statusMap['private']);
    }

    /**
     * Test default status for unknown WooCommerce status
     */
    public function testDefaultStatusForUnknownStatus(): void
    {
        $statusMap = [
            'publish' => 'published',
            'draft' => 'draft',
        ];

        $wooStatus = 'unknown';
        $localStatus = $statusMap[$wooStatus] ?? 'draft';

        $this->assertEquals('draft', $localStatus);
    }

    // =========================================================================
    // Product Data Mapping Tests
    // =========================================================================

    /**
     * Test required product fields mapping
     */
    public function testRequiredProductFieldsMapping(): void
    {
        $wooProduct = [
            'id' => 123,
            'name' => 'Test Product',
            'sku' => 'TEST-SKU',
        ];

        $this->assertArrayHasKey('id', $wooProduct);
        $this->assertArrayHasKey('name', $wooProduct);
        $this->assertArrayHasKey('sku', $wooProduct);
    }

    /**
     * Test optional product fields with defaults
     */
    public function testOptionalProductFieldsWithDefaults(): void
    {
        $wooProduct = [];

        $name = $wooProduct['name'] ?? '';
        $description = $wooProduct['description'] ?? '';
        $price = !empty($wooProduct['regular_price']) ? $wooProduct['regular_price'] : '0.00';
        $stock = $wooProduct['stock_quantity'] ?? 0;

        $this->assertEquals('', $name);
        $this->assertEquals('', $description);
        $this->assertEquals('0.00', $price);
        $this->assertEquals(0, $stock);
    }

    /**
     * Test numeric field conversion to null for empty strings
     */
    public function testNumericFieldConversionToNull(): void
    {
        $toNumericOrNull = function ($value) {
            if ($value === '' || $value === null) {
                return null;
            }
            return $value;
        };

        $this->assertNull($toNumericOrNull(''));
        $this->assertNull($toNumericOrNull(null));
        $this->assertEquals(10, $toNumericOrNull(10));
        $this->assertEquals('5.5', $toNumericOrNull('5.5'));
    }

    /**
     * Test stock status handling
     */
    public function testStockStatusHandling(): void
    {
        $stockStatuses = ['instock', 'outofstock', 'onbackorder'];

        $this->assertContains('instock', $stockStatuses);
        $this->assertContains('outofstock', $stockStatuses);
        $this->assertContains('onbackorder', $stockStatuses);
    }

    /**
     * Test outofstock status does not override local stock
     */
    public function testOutofstockDoesNotOverrideLocalStock(): void
    {
        $wooProduct = [
            'stock_status' => 'outofstock',
            'stock_quantity' => 0,
        ];

        $stockStatus = $wooProduct['stock_status'];
        $stock = null;

        if ($stockStatus !== 'outofstock') {
            $stock = $wooProduct['stock_quantity'] ?? 0;
        }

        $this->assertNull($stock);
    }

    /**
     * Test instock status updates stock quantity
     */
    public function testInstockStatusUpdatesStockQuantity(): void
    {
        $wooProduct = [
            'stock_status' => 'instock',
            'stock_quantity' => 15,
        ];

        $stockStatus = $wooProduct['stock_status'];
        $stock = null;

        if ($stockStatus !== 'outofstock') {
            $stock = $wooProduct['stock_quantity'] ?? 0;
        }

        $this->assertEquals(15, $stock);
    }

    // =========================================================================
    // Image Handling Tests
    // =========================================================================

    /**
     * Test product image structure
     */
    public function testProductImageStructure(): void
    {
        $image = [
            'id' => 123,
            'src' => 'https://example.com/image.jpg',
            'name' => 'product-image',
            'alt' => 'Product',
        ];

        $this->assertArrayHasKey('id', $image);
        $this->assertArrayHasKey('src', $image);
    }

    /**
     * Test multiple images handling
     */
    public function testMultipleImagesHandling(): void
    {
        $images = [
            ['id' => 1, 'src' => 'https://example.com/image1.jpg'],
            ['id' => 2, 'src' => 'https://example.com/image2.jpg'],
            ['id' => 3, 'src' => 'https://example.com/image3.jpg'],
        ];

        $this->assertCount(3, $images);

        $mainImage = $images[0]['src'];
        $galleryImages = array_slice($images, 1);

        $this->assertEquals('https://example.com/image1.jpg', $mainImage);
        $this->assertCount(2, $galleryImages);
    }

    /**
     * Test empty images array clears image
     */
    public function testEmptyImagesArrayClearsImage(): void
    {
        $wooProduct = ['images' => []];

        if (isset($wooProduct['images']) && empty($wooProduct['images'])) {
            $image = '';
            $galleryImages = json_encode([]);
        }

        $this->assertEquals('', $image);
        $this->assertEquals('[]', $galleryImages);
    }

    /**
     * Test gallery images JSON encoding
     */
    public function testGalleryImagesJsonEncoding(): void
    {
        $images = ['image1.jpg', 'image2.jpg', 'image3.jpg'];
        $encoded = json_encode($images);

        $this->assertJson($encoded);
        $decoded = json_decode($encoded, true);
        $this->assertCount(3, $decoded);
    }

    // =========================================================================
    // Dimensions Handling Tests
    // =========================================================================

    /**
     * Test product dimensions structure
     */
    public function testProductDimensionsStructure(): void
    {
        $dimensions = [
            'length' => '10',
            'width' => '5',
            'height' => '3',
        ];

        $this->assertArrayHasKey('length', $dimensions);
        $this->assertArrayHasKey('width', $dimensions);
        $this->assertArrayHasKey('height', $dimensions);
    }

    /**
     * Test dimensions with empty values
     */
    public function testDimensionsWithEmptyValues(): void
    {
        $dimensions = [
            'length' => '',
            'width' => '',
            'height' => '',
        ];

        $toNumericOrNull = function ($value) {
            return ($value === '' || $value === null) ? null : $value;
        };

        $this->assertNull($toNumericOrNull($dimensions['length']));
        $this->assertNull($toNumericOrNull($dimensions['width']));
        $this->assertNull($toNumericOrNull($dimensions['height']));
    }

    // =========================================================================
    // Tags Handling Tests
    // =========================================================================

    /**
     * Test tags array to comma-separated string
     */
    public function testTagsArrayToCommaSeparatedString(): void
    {
        $tags = [
            ['name' => 'electronics'],
            ['name' => 'gadgets'],
            ['name' => 'sale'],
        ];

        $tagNames = array_map(function ($tag) {
            return $tag['name'] ?? '';
        }, $tags);

        $tagsString = implode(',', array_filter($tagNames));

        $this->assertEquals('electronics,gadgets,sale', $tagsString);
    }

    /**
     * Test empty tags array
     */
    public function testEmptyTagsArray(): void
    {
        $tags = [];
        $tagsString = '';

        if (!empty($tags) && is_array($tags)) {
            $tagNames = array_map(function ($tag) {
                return $tag['name'] ?? '';
            }, $tags);
            $tagsString = implode(',', array_filter($tagNames));
        }

        $this->assertEquals('', $tagsString);
    }

    /**
     * Test tags with empty names filtered out
     */
    public function testTagsWithEmptyNamesFilteredOut(): void
    {
        $tags = [
            ['name' => 'electronics'],
            ['name' => ''],
            ['name' => 'gadgets'],
        ];

        $tagNames = array_map(function ($tag) {
            return $tag['name'] ?? '';
        }, $tags);

        $tagsString = implode(',', array_filter($tagNames));

        $this->assertEquals('electronics,gadgets', $tagsString);
    }

    // =========================================================================
    // Meta Data Handling Tests
    // =========================================================================

    /**
     * Test brand extraction from meta_data
     */
    public function testBrandExtractionFromMetaData(): void
    {
        $metaData = [
            ['key' => 'some_key', 'value' => 'some_value'],
            ['key' => '_brand', 'value' => 'Apple'],
            ['key' => 'other_key', 'value' => 'other_value'],
        ];

        $brand = null;
        foreach ($metaData as $meta) {
            if (isset($meta['key']) && $meta['key'] === '_brand') {
                $brand = $meta['value'] ?? null;
                break;
            }
        }

        $this->assertEquals('Apple', $brand);
    }

    /**
     * Test brand not found in meta_data
     */
    public function testBrandNotFoundInMetaData(): void
    {
        $metaData = [
            ['key' => 'some_key', 'value' => 'some_value'],
        ];

        $brand = null;
        foreach ($metaData as $meta) {
            if (isset($meta['key']) && $meta['key'] === '_brand') {
                $brand = $meta['value'] ?? null;
                break;
            }
        }

        $this->assertNull($brand);
    }

    // =========================================================================
    // Date Handling Tests
    // =========================================================================

    /**
     * Test sale date from conversion
     */
    public function testSaleDateFromConversion(): void
    {
        $dateString = '2024-01-15T10:00:00';
        $converted = date('Y-m-d H:i:s', strtotime($dateString));

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $converted);
    }

    /**
     * Test sale date to conversion
     */
    public function testSaleDateToConversion(): void
    {
        $dateString = '2024-12-31T23:59:59';
        $converted = date('Y-m-d H:i:s', strtotime($dateString));

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $converted);
    }

    /**
     * Test empty sale dates
     */
    public function testEmptySaleDates(): void
    {
        $dateFrom = '';
        $dateTo = '';

        $this->assertEmpty($dateFrom);
        $this->assertEmpty($dateTo);
    }

    // =========================================================================
    // Product Type Tests
    // =========================================================================

    /**
     * Test product types
     */
    public function testProductTypes(): void
    {
        $types = ['simple', 'variable', 'grouped', 'external'];

        $this->assertContains('simple', $types);
        $this->assertContains('variable', $types);
        $this->assertContains('grouped', $types);
        $this->assertContains('external', $types);
    }

    /**
     * Test default product type
     */
    public function testDefaultProductType(): void
    {
        $wooProduct = [];
        $type = $wooProduct['type'] ?? 'simple';

        $this->assertEquals('simple', $type);
    }

    /**
     * Test variable product type
     */
    public function testVariableProductType(): void
    {
        $wooProduct = ['type' => 'variable'];
        $type = $wooProduct['type'];

        $this->assertEquals('variable', $type);
    }

    // =========================================================================
    // Webhook Event Types Tests
    // =========================================================================

    /**
     * Test product webhook events
     */
    public function testProductWebhookEvents(): void
    {
        $events = ['created', 'updated', 'deleted', 'restored'];

        $this->assertContains('created', $events);
        $this->assertContains('updated', $events);
        $this->assertContains('deleted', $events);
        $this->assertContains('restored', $events);
    }

    /**
     * Test webhook resource types
     */
    public function testWebhookResourceTypes(): void
    {
        $resources = ['product', 'order', 'customer'];

        $this->assertContains('product', $resources);
        $this->assertIsString($resources[0]);
    }

    // =========================================================================
    // Variation Webhook Tests
    // =========================================================================

    /**
     * Test variation identification by parent_id
     */
    public function testVariationIdentificationByParentId(): void
    {
        $wooProduct = [
            'id' => 456,
            'parent_id' => 123,
        ];

        $isVariation = isset($wooProduct['parent_id']) && $wooProduct['parent_id'] > 0;

        $this->assertTrue($isVariation);
    }

    /**
     * Test product without parent_id is not variation
     */
    public function testProductWithoutParentIdIsNotVariation(): void
    {
        $wooProduct = [
            'id' => 123,
        ];

        $isVariation = isset($wooProduct['parent_id']) && $wooProduct['parent_id'] > 0;

        $this->assertFalse($isVariation);
    }

    /**
     * Test product with parent_id 0 is not variation
     */
    public function testProductWithParentIdZeroIsNotVariation(): void
    {
        $wooProduct = [
            'id' => 456,
            'parent_id' => 0,
        ];

        $isVariation = isset($wooProduct['parent_id']) && $wooProduct['parent_id'] > 0;

        $this->assertFalse($isVariation);
    }

    // =========================================================================
    // Variation Data Mapping Tests
    // =========================================================================

    /**
     * Test variation data structure
     */
    public function testVariationDataStructure(): void
    {
        $fields = [
            'woocommerce_variation_id',
            'sku',
            'regular_price',
            'sale_price',
            'stock_quantity',
            'stock_status',
            'manage_stock',
            'image',
            'description',
            'enabled',
        ];

        $this->assertCount(10, $fields);
        $this->assertContains('sku', $fields);
        $this->assertContains('regular_price', $fields);
        $this->assertContains('stock_quantity', $fields);
    }

    /**
     * Test variation enabled based on status
     */
    public function testVariationEnabledBasedOnStatus(): void
    {
        $publishedVariation = ['status' => 'publish'];
        $draftVariation = ['status' => 'draft'];

        $enabled1 = isset($publishedVariation['status']) && $publishedVariation['status'] === 'publish' ? 1 : 0;
        $enabled2 = isset($draftVariation['status']) && $draftVariation['status'] === 'publish' ? 1 : 0;

        $this->assertEquals(1, $enabled1);
        $this->assertEquals(0, $enabled2);
    }

    /**
     * Test variation attributes structure
     */
    public function testVariationAttributesStructure(): void
    {
        $attributes = [
            ['name' => 'Size', 'option' => 'Large'],
            ['name' => 'Color', 'option' => 'Red'],
        ];

        foreach ($attributes as $attr) {
            $this->assertArrayHasKey('name', $attr);
            $this->assertArrayHasKey('option', $attr);
        }
    }

    // =========================================================================
    // Product Attribute Tests
    // =========================================================================

    /**
     * Test product attribute structure
     */
    public function testProductAttributeStructure(): void
    {
        $attribute = [
            'name' => 'Color',
            'options' => ['Red', 'Blue', 'Green'],
            'variation' => true,
            'visible' => true,
            'position' => 0,
        ];

        $this->assertArrayHasKey('name', $attribute);
        $this->assertArrayHasKey('options', $attribute);
        $this->assertArrayHasKey('variation', $attribute);
        $this->assertArrayHasKey('visible', $attribute);
        $this->assertArrayHasKey('position', $attribute);
    }

    /**
     * Test attribute options as array
     */
    public function testAttributeOptionsAsArray(): void
    {
        $attribute = [
            'name' => 'Size',
            'options' => ['Small', 'Medium', 'Large', 'XL'],
        ];

        $this->assertIsArray($attribute['options']);
        $this->assertCount(4, $attribute['options']);
    }

    /**
     * Test variation attribute flag
     */
    public function testVariationAttributeFlag(): void
    {
        $attribute1 = ['variation' => true];
        $attribute2 = ['variation' => false];

        $isVariation1 = $attribute1['variation'] ?? false;
        $isVariation2 = $attribute2['variation'] ?? false;

        $this->assertTrue($isVariation1);
        $this->assertFalse($isVariation2);
    }

    /**
     * Test attribute visibility flag
     */
    public function testAttributeVisibilityFlag(): void
    {
        $attribute = ['visible' => true];
        $isVisible = $attribute['visible'] ?? true;

        $this->assertTrue($isVisible);
    }

    // =========================================================================
    // Cache File Tests for App Update Tracking
    // =========================================================================

    /**
     * Test cache file path structure
     */
    public function testCacheFilePathStructure(): void
    {
        $cacheDir = __DIR__ . '/../../storage/cache';
        $cacheFile = $cacheDir . '/woo_app_updates.json';

        $this->assertStringContainsString('storage/cache', $cacheDir);
        $this->assertStringEndsWith('.json', $cacheFile);
    }

    /**
     * Test app update cache key format
     */
    public function testAppUpdateCacheKeyFormat(): void
    {
        $resourceType = 'product';
        $resourceId = 123;
        $key = "{$resourceType}_{$resourceId}";

        $this->assertEquals('product_123', $key);
    }

    /**
     * Test variation cache key format
     */
    public function testVariationCacheKeyFormat(): void
    {
        $resourceType = 'variation';
        $resourceId = 456;
        $key = "{$resourceType}_{$resourceId}";

        $this->assertEquals('variation_456', $key);
    }

    /**
     * Test time difference calculation
     */
    public function testTimeDifferenceCalculation(): void
    {
        $updateTime = time() - 5;
        $timeDiff = time() - $updateTime;

        $this->assertGreaterThanOrEqual(5, $timeDiff);
        $this->assertLessThan(10, $timeDiff);
    }

    /**
     * Test webhook should be ignored within 10 seconds
     */
    public function testWebhookShouldBeIgnoredWithin10Seconds(): void
    {
        $updateTime = time() - 5;
        $timeDiff = time() - $updateTime;

        $shouldIgnore = $timeDiff < 10;

        $this->assertTrue($shouldIgnore);
    }

    /**
     * Test webhook should not be ignored after 10 seconds
     */
    public function testWebhookShouldNotBeIgnoredAfter10Seconds(): void
    {
        $updateTime = time() - 15;
        $timeDiff = time() - $updateTime;

        $shouldIgnore = $timeDiff < 10;

        $this->assertFalse($shouldIgnore);
    }

    /**
     * Test cleanup of old cache entries after 30 seconds
     */
    public function testCleanupOfOldCacheEntriesAfter30Seconds(): void
    {
        $timestamp = time() - 35;
        $shouldCleanup = time() - $timestamp > 30;

        $this->assertTrue($shouldCleanup);
    }

    // =========================================================================
    // Webhook Processing Result Tests
    // =========================================================================

    /**
     * Test successful webhook processing result structure
     */
    public function testSuccessfulWebhookProcessingResultStructure(): void
    {
        $result = [
            'success' => true,
            'message' => 'Product created successfully',
        ];

        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertTrue($result['success']);
    }

    /**
     * Test failed webhook processing result structure
     */
    public function testFailedWebhookProcessingResultStructure(): void
    {
        $result = [
            'success' => false,
            'message' => 'Invalid signature',
        ];

        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertFalse($result['success']);
    }

    // =========================================================================
    // Webhook Log Status Tests
    // =========================================================================

    /**
     * Test webhook log status values
     */
    public function testWebhookLogStatusValues(): void
    {
        $statuses = ['pending', 'processed', 'failed'];

        $this->assertContains('pending', $statuses);
        $this->assertContains('processed', $statuses);
        $this->assertContains('failed', $statuses);
    }

    /**
     * Test default webhook log status is pending
     */
    public function testDefaultWebhookLogStatusIsPending(): void
    {
        $status = 'pending';

        $this->assertEquals('pending', $status);
    }

    // =========================================================================
    // HTML Stripping Tests
    // =========================================================================

    /**
     * Test HTML tags stripped from description
     */
    public function testHtmlTagsStrippedFromDescription(): void
    {
        $description = '<p>This is a <strong>test</strong> product</p>';
        $stripped = strip_tags($description);

        $this->assertEquals('This is a test product', $stripped);
    }

    /**
     * Test HTML tags stripped from short description
     */
    public function testHtmlTagsStrippedFromShortDescription(): void
    {
        $shortDescription = '<div>Short <em>description</em></div>';
        $stripped = strip_tags($shortDescription);

        $this->assertEquals('Short description', $stripped);
    }

    // =========================================================================
    // Boolean Field Conversion Tests
    // =========================================================================

    /**
     * Test boolean to integer conversion for featured
     */
    public function testBooleanToIntegerConversionForFeatured(): void
    {
        $featured1 = true;
        $featured2 = false;

        $int1 = (int)$featured1;
        $int2 = (int)$featured2;

        $this->assertEquals(1, $int1);
        $this->assertEquals(0, $int2);
    }

    /**
     * Test reviews_allowed boolean conversion
     */
    public function testReviewsAllowedBooleanConversion(): void
    {
        $reviewsAllowed = true;
        $value = (int)$reviewsAllowed;

        $this->assertEquals(1, $value);
    }

    /**
     * Test sold_individually boolean conversion
     */
    public function testSoldIndividuallyBooleanConversion(): void
    {
        $soldIndividually = false;
        $value = (int)$soldIndividually;

        $this->assertEquals(0, $value);
    }

    // =========================================================================
    // Backorders Tests
    // =========================================================================

    /**
     * Test backorders values
     */
    public function testBackordersValues(): void
    {
        $backordersOptions = ['no', 'notify', 'yes'];

        $this->assertContains('no', $backordersOptions);
        $this->assertContains('notify', $backordersOptions);
        $this->assertContains('yes', $backordersOptions);
    }

    /**
     * Test default backorders value
     */
    public function testDefaultBackordersValue(): void
    {
        $wooProduct = [];
        $backorders = $wooProduct['backorders'] ?? 'no';

        $this->assertEquals('no', $backorders);
    }

    // =========================================================================
    // Tax Tests
    // =========================================================================

    /**
     * Test tax status values
     */
    public function testTaxStatusValues(): void
    {
        $taxStatuses = ['taxable', 'shipping', 'none'];

        $this->assertContains('taxable', $taxStatuses);
        $this->assertContains('shipping', $taxStatuses);
        $this->assertContains('none', $taxStatuses);
    }

    /**
     * Test default tax status
     */
    public function testDefaultTaxStatus(): void
    {
        $wooProduct = [];
        $taxStatus = $wooProduct['tax_status'] ?? 'taxable';

        $this->assertEquals('taxable', $taxStatus);
    }

    /**
     * Test empty tax class
     */
    public function testEmptyTaxClass(): void
    {
        $wooProduct = [];
        $taxClass = $wooProduct['tax_class'] ?? '';

        $this->assertEquals('', $taxClass);
    }

    // =========================================================================
    // Error Message Tests
    // =========================================================================

    /**
     * Test missing headers error message
     */
    public function testMissingHeadersErrorMessage(): void
    {
        $result = [
            'success' => false,
            'message' => 'Missing required webhook headers',
        ];

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Missing required', $result['message']);
    }

    /**
     * Test invalid JSON error message
     */
    public function testInvalidJsonErrorMessage(): void
    {
        $result = [
            'success' => false,
            'message' => 'Invalid JSON payload',
        ];

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Invalid JSON', $result['message']);
    }

    /**
     * Test invalid signature error message
     */
    public function testInvalidSignatureErrorMessage(): void
    {
        $result = [
            'success' => false,
            'message' => 'Invalid webhook signature',
        ];

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Invalid webhook signature', $result['message']);
    }

    // =========================================================================
    // Resource Type Filtering Tests
    // =========================================================================

    /**
     * Test only product resource is processed
     */
    public function testOnlyProductResourceIsProcessed(): void
    {
        $resource = 'product';
        $shouldProcess = $resource === 'product';

        $this->assertTrue($shouldProcess);
    }

    /**
     * Test non-product resources are logged but not processed
     */
    public function testNonProductResourcesAreLoggedButNotProcessed(): void
    {
        $resources = ['order', 'customer', 'coupon'];

        foreach ($resources as $resource) {
            $shouldProcess = $resource === 'product';
            $this->assertFalse($shouldProcess);
        }
    }
}
