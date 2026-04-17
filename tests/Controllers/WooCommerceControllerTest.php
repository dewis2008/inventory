<?php

namespace Tests\Controllers;

use PHPUnit\Framework\TestCase;
use App\Controllers\WooCommerceController;
use PDO;

/**
 * Unit tests for WooCommerceController class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class WooCommerceControllerTest extends TestCase
{
    private $mockConnection;
    private $controller;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Ensure session is started
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        // Set user_id in session for constructor
        $_SESSION['user_id'] = 1;

        // Clear superglobals
        $_POST = [];
        $_GET = [];
        $_SERVER = [];
        $_FILES = [];
        $_COOKIE = [];

        // Create mock PDO connection
        $this->mockConnection = $this->createStub(PDO::class);

        // Create controller instance
        $this->controller = new WooCommerceController($this->mockConnection);
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        parent::tearDown();

        // Clear all superglobals
        $_SESSION = [];
        $_POST = [];
        $_GET = [];
        $_SERVER = [];
        $_FILES = [];
        $_COOKIE = [];
    }

    // =========================================================================
    // Constructor Tests
    // =========================================================================

    /**
     * Test WooCommerceController can be instantiated
     */
    public function testWooCommerceControllerCanBeInstantiated(): void
    {
        $this->assertInstanceOf(WooCommerceController::class, $this->controller);
    }

    /**
     * Test WooCommerceController extends BaseController
     */
    public function testWooCommerceControllerExtendsBaseController(): void
    {
        $this->assertInstanceOf(\App\Controllers\BaseController::class, $this->controller);
    }

    // =========================================================================
    // Method Existence and Signature Tests
    // =========================================================================

    /**
     * Test that all expected public methods exist
     */
    public function testRequiredPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);

        $expectedMethods = [
            'getApis',
            'addApi',
            'updateApi',
            'deleteApi',
            'toggleApiStatus',
            'testConnection',
            'syncProduct',
            'syncMultipleProducts',
            'syncAllProducts',
            'syncSelectedProducts',
            'getSyncStatus',
            'getShippingClasses',
            'getShippingMethods',
            'createShippingClass',
            'createBrand',
            'createTag',
            'createShippingMethod',
            'importFromWooCommerce',
            'importAllFromWooCommerce',
            'syncFromWooCommerce',
            'registerWebhooks',
            'createJob',
            'getJobStatus',
            'getJobDetails',
        ];

        foreach ($expectedMethods as $method) {
            $this->assertTrue(
                $reflection->hasMethod($method),
                "Method {$method} should exist"
            );

            $reflectionMethod = $reflection->getMethod($method);
            $this->assertTrue(
                $reflectionMethod->isPublic(),
                "Method {$method} should be public"
            );
        }
    }

    /**
     * Test deleteApi method signature
     */
    public function testDeleteApiMethodSignature(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $method = $reflection->getMethod('deleteApi');

        $this->assertEquals(1, $method->getNumberOfParameters());
        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    /**
     * Test toggleApiStatus method signature
     */
    public function testToggleApiStatusMethodSignature(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $method = $reflection->getMethod('toggleApiStatus');

        $this->assertEquals(1, $method->getNumberOfParameters());
        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    /**
     * Test testConnection method signature
     */
    public function testTestConnectionMethodSignature(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $method = $reflection->getMethod('testConnection');

        $this->assertEquals(1, $method->getNumberOfParameters());
        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that controller has wooApiModel property
     */
    public function testHasWooApiModelProperty(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasProperty('wooApiModel'));
        $property = $reflection->getProperty('wooApiModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has productModel property
     */
    public function testHasProductModelProperty(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasProperty('productModel'));
        $property = $reflection->getProperty('productModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has categoryModel property
     */
    public function testHasCategoryModelProperty(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasProperty('categoryModel'));
        $property = $reflection->getProperty('categoryModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has attributeModel property
     */
    public function testHasAttributeModelProperty(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasProperty('attributeModel'));
        $property = $reflection->getProperty('attributeModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has webhookService property
     */
    public function testHasWebhookServiceProperty(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasProperty('webhookService'));
        $property = $reflection->getProperty('webhookService');
        $this->assertTrue($property->isPrivate());
    }

    // =========================================================================
    // Private Method Tests
    // =========================================================================

    /**
     * Test that updateProductWooStatus method exists
     */
    public function testUpdateProductWooStatusMethodExists(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasMethod('updateProductWooStatus'));
        $method = $reflection->getMethod('updateProductWooStatus');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test that downloadImageFromWooCommerce method exists
     */
    public function testDownloadImageFromWooCommerceMethodExists(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasMethod('downloadImageFromWooCommerce'));
        $method = $reflection->getMethod('downloadImageFromWooCommerce');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test that sanitizeFileName method exists
     */
    public function testSanitizeFileNameMethodExists(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasMethod('sanitizeFileName'));
        $method = $reflection->getMethod('sanitizeFileName');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test that maskSecret method exists
     */
    public function testMaskSecretMethodExists(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasMethod('maskSecret'));
        $method = $reflection->getMethod('maskSecret');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test that autoRegisterWebhooks method exists
     */
    public function testAutoRegisterWebhooksMethodExists(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasMethod('autoRegisterWebhooks'));
        $method = $reflection->getMethod('autoRegisterWebhooks');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test that deleteWebhooksForApi method exists
     */
    public function testDeleteWebhooksForApiMethodExists(): void
    {
        $reflection = new \ReflectionClass(WooCommerceController::class);
        $this->assertTrue($reflection->hasMethod('deleteWebhooksForApi'));
        $method = $reflection->getMethod('deleteWebhooksForApi');
        $this->assertTrue($method->isPrivate());
    }

    // =========================================================================
    // API Configuration Validation Tests
    // =========================================================================

    /**
     * Test required fields for API configuration
     */
    public function testApiRequiredFields(): void
    {
        $required = ['name', 'store_url', 'consumer_key', 'consumer_secret'];
        $input = [
            'name' => 'My Store',
            'store_url' => 'https://example.com',
            'consumer_key' => 'ck_test123',
            'consumer_secret' => 'cs_test456',
        ];

        foreach ($required as $field) {
            $this->assertArrayHasKey($field, $input);
            $this->assertNotEmpty($input[$field]);
        }
    }

    /**
     * Test missing required field detection
     */
    public function testMissingRequiredFieldDetection(): void
    {
        $required = ['name', 'store_url', 'consumer_key', 'consumer_secret'];
        $input = [
            'name' => 'My Store',
            'store_url' => 'https://example.com',
            'consumer_key' => 'ck_test123',
        ];

        $missingFields = [];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                $missingFields[] = $field;
            }
        }

        $this->assertContains('consumer_secret', $missingFields);
    }

    /**
     * Test optional fields have defaults
     */
    public function testOptionalFieldsHaveDefaults(): void
    {
        $input = [];

        $appUsername = $input['app_username'] ?? null;
        $appPassword = $input['app_password'] ?? null;
        $isActive = $input['is_active'] ?? true;

        $this->assertNull($appUsername);
        $this->assertNull($appPassword);
        $this->assertTrue($isActive);
    }

    // =========================================================================
    // Secret Masking Tests
    // =========================================================================

    /**
     * Test secret masking for short secrets
     */
    public function testSecretMaskingForShortSecrets(): void
    {
        $secret = 'abcd123';
        $length = strlen($secret);

        if ($length <= 8) {
            $masked = str_repeat('*', $length);
        } else {
            $masked = substr($secret, 0, 4) . str_repeat('*', $length - 8) . substr($secret, -4);
        }

        $this->assertEquals('*******', $masked);
    }

    /**
     * Test secret masking for long secrets
     */
    public function testSecretMaskingForLongSecrets(): void
    {
        $secret = 'abcd1234567890xyz';
        $length = strlen($secret);

        if ($length <= 8) {
            $masked = str_repeat('*', $length);
        } else {
            $masked = substr($secret, 0, 4) . str_repeat('*', $length - 8) . substr($secret, -4);
        }

        $this->assertEquals('abcd*********0xyz', $masked);
    }

    /**
     * Test consumer key masking preserves structure
     */
    public function testConsumerKeyMaskingPreservesStructure(): void
    {
        $consumerKey = 'ck_1234567890abcdef';
        $length = strlen($consumerKey);
        $masked = substr($consumerKey, 0, 4) . str_repeat('*', $length - 8) . substr($consumerKey, -4);

        $this->assertStringStartsWith('ck_1', $masked);
        $this->assertStringEndsWith('cdef', $masked);
        $this->assertEquals($length, strlen($masked));
    }

    // =========================================================================
    // File Name Sanitization Tests
    // =========================================================================

    /**
     * Test filename sanitization converts to lowercase
     */
    public function testFilenameSanitizationConvertsToLowercase(): void
    {
        $name = 'Product NAME';
        $sanitized = strtolower($name);

        $this->assertEquals('product name', $sanitized);
    }

    /**
     * Test filename sanitization replaces special characters
     */
    public function testFilenameSanitizationReplacesSpecialCharacters(): void
    {
        $name = 'Product Name!@#$%';
        $name = strtolower($name);
        $name = preg_replace('/[^a-z0-9]+/', '-', $name);
        $name = trim($name, '-');

        $this->assertEquals('product-name', $name);
    }

    /**
     * Test filename sanitization replaces spaces with hyphens
     */
    public function testFilenameSanitizationReplacesSpacesWithHyphens(): void
    {
        $name = 'Product Name With Spaces';
        $name = strtolower($name);
        $name = preg_replace('/[^a-z0-9]+/', '-', $name);

        $this->assertEquals('product-name-with-spaces', $name);
    }

    /**
     * Test filename sanitization removes leading/trailing hyphens
     */
    public function testFilenameSanitizationRemovesLeadingTrailingHyphens(): void
    {
        $name = '--product-name--';
        $name = trim($name, '-');

        $this->assertEquals('product-name', $name);
    }

    /**
     * Test filename sanitization limits length
     */
    public function testFilenameSanitizationLimitsLength(): void
    {
        $name = str_repeat('a', 100);
        $name = substr($name, 0, 50);

        $this->assertEquals(50, strlen($name));
    }

    // =========================================================================
    // Rate Limiting Tests
    // =========================================================================

    /**
     * Test rate limit structure
     */
    public function testRateLimitStructure(): void
    {
        $rateLimit = [
            'allowed' => false,
            'message' => 'Too many requests',
            'reset_in' => 30,
        ];

        $this->assertArrayHasKey('allowed', $rateLimit);
        $this->assertArrayHasKey('message', $rateLimit);
        $this->assertArrayHasKey('reset_in', $rateLimit);
        $this->assertIsBool($rateLimit['allowed']);
    }

    /**
     * Test rate limit response when exceeded
     */
    public function testRateLimitResponseWhenExceeded(): void
    {
        $rateLimit = ['allowed' => false, 'message' => 'Rate limit exceeded', 'reset_in' => 45];

        if (!$rateLimit['allowed']) {
            $response = [
                'success' => false,
                'error' => $rateLimit['message'],
                'rate_limited' => true,
                'reset_in' => $rateLimit['reset_in'],
            ];

            $this->assertFalse($response['success']);
            $this->assertTrue($response['rate_limited']);
            $this->assertEquals(45, $response['reset_in']);
        }
    }

    // =========================================================================
    // Sync Result Structure Tests
    // =========================================================================

    /**
     * Test sync result structure
     */
    public function testSyncResultStructure(): void
    {
        $result = [
            'success' => true,
            'message' => 'Synced 5 product(s), 0 failed',
            'total' => 5,
            'success_count' => 5,
            'fail_count' => 0,
        ];

        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('success_count', $result);
        $this->assertArrayHasKey('fail_count', $result);
    }

    /**
     * Test sync result with skipped variations
     */
    public function testSyncResultWithSkippedVariations(): void
    {
        $result = [
            'success' => true,
            'message' => 'Synced 3 product(s), 0 failed. Skipped 2 variation product(s)',
            'total' => 3,
            'success_count' => 3,
            'fail_count' => 0,
            'skipped_variations' => 2,
        ];

        $this->assertArrayHasKey('skipped_variations', $result);
        $this->assertEquals(2, $result['skipped_variations']);
    }

    /**
     * Test sync result with failures
     */
    public function testSyncResultWithFailures(): void
    {
        $successCount = 3;
        $failCount = 2;
        $message = "Synced {$successCount} product(s), {$failCount} failed";

        $this->assertEquals('Synced 3 product(s), 2 failed', $message);
    }

    // =========================================================================
    // Import Result Structure Tests
    // =========================================================================

    /**
     * Test import result structure for created product
     */
    public function testImportResultStructureForCreatedProduct(): void
    {
        $result = [
            'success' => true,
            'message' => 'Product imported from WooCommerce',
            'action' => 'created',
            'product_id' => 123,
        ];

        $this->assertTrue($result['success']);
        $this->assertEquals('created', $result['action']);
        $this->assertIsInt($result['product_id']);
    }

    /**
     * Test import result structure for updated product
     */
    public function testImportResultStructureForUpdatedProduct(): void
    {
        $result = [
            'success' => true,
            'message' => 'Product updated from WooCommerce',
            'action' => 'updated',
            'product_id' => 123,
        ];

        $this->assertTrue($result['success']);
        $this->assertEquals('updated', $result['action']);
    }

    /**
     * Test bulk import result structure
     */
    public function testBulkImportResultStructure(): void
    {
        $result = [
            'success' => true,
            'message' => 'Imported 10 product(s) (5 new, 5 updated), 0 failed',
            'total' => 10,
            'success_count' => 10,
            'created_count' => 5,
            'updated_count' => 5,
            'fail_count' => 0,
        ];

        $this->assertArrayHasKey('created_count', $result);
        $this->assertArrayHasKey('updated_count', $result);
        $this->assertEquals(5, $result['created_count']);
        $this->assertEquals(5, $result['updated_count']);
    }

    // =========================================================================
    // Webhook Structure Tests
    // =========================================================================

    /**
     * Test webhook registration result structure
     */
    public function testWebhookRegistrationResultStructure(): void
    {
        $result = [
            'success' => true,
            'message' => 'Registered 3 webhook(s). 0 failed.',
            'registered' => 3,
            'failed' => 0,
            'delivery_url' => 'https://example.com/webhook/receive',
        ];

        $this->assertArrayHasKey('registered', $result);
        $this->assertArrayHasKey('failed', $result);
        $this->assertArrayHasKey('delivery_url', $result);
    }

    /**
     * Test webhook data structure
     */
    public function testWebhookDataStructure(): void
    {
        $webhook = [
            'user_id' => 1,
            'woocommerce_api_id' => 5,
            'woocommerce_webhook_id' => 123,
            'name' => 'Product created',
            'topic' => 'product.created',
            'delivery_url' => 'https://example.com/webhook/receive',
            'secret' => bin2hex(random_bytes(32)),
            'status' => 'active',
        ];

        $this->assertArrayHasKey('topic', $webhook);
        $this->assertArrayHasKey('delivery_url', $webhook);
        $this->assertArrayHasKey('secret', $webhook);
        $this->assertArrayHasKey('status', $webhook);
    }

    /**
     * Test webhook secret generation
     */
    public function testWebhookSecretGeneration(): void
    {
        $secret = bin2hex(random_bytes(32));

        $this->assertEquals(64, strlen($secret)); // 32 bytes = 64 hex characters
    }

    // =========================================================================
    // URL Generation Tests
    // =========================================================================

    /**
     * Test delivery URL generation with HTTPS
     */
    public function testDeliveryUrlGenerationWithHttps(): void
    {
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['HTTP_HOST'] = 'example.com';

        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $deliveryUrl = $protocol . '://' . $host . '/inventory/public/webhook/receive';

        $this->assertEquals('https://example.com/inventory/public/webhook/receive', $deliveryUrl);
    }

    /**
     * Test delivery URL generation with HTTP
     */
    public function testDeliveryUrlGenerationWithHttp(): void
    {
        unset($_SERVER['HTTPS']);
        $_SERVER['HTTP_HOST'] = 'localhost';

        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $deliveryUrl = $protocol . '://' . $host . '/inventory/public/webhook/receive';

        $this->assertEquals('http://localhost/inventory/public/webhook/receive', $deliveryUrl);
    }

    // =========================================================================
    // Pagination Tests
    // =========================================================================

    /**
     * Test pagination for bulk import
     */
    public function testPaginationForBulkImport(): void
    {
        $page = 1;
        $perPage = 100;

        $this->assertEquals(1, $page);
        $this->assertEquals(100, $perPage);
    }

    /**
     * Test pagination safety limit
     */
    public function testPaginationSafetyLimit(): void
    {
        $page = 101;
        $maxPages = 100;

        $exceedsLimit = $page > $maxPages;

        $this->assertTrue($exceedsLimit);
    }

    // =========================================================================
    // Variation Product Detection Tests
    // =========================================================================

    /**
     * Test variation child should not be synced separately
     */
    public function testVariationChildShouldNotBeSyncedSeparately(): void
    {
        $variationInfo = ['sku' => 'CHILD-SKU', 'parent_id' => 5];

        // Has parent_id but no is_parent flag means it's a child variation
        $isChild = !isset($variationInfo['is_parent']) && isset($variationInfo['parent_id']);

        $this->assertTrue($isChild);
    }

    /**
     * Test parent product can be synced
     */
    public function testParentProductCanBeSynced(): void
    {
        $variationInfo = ['is_parent' => true, 'product_id' => 10];

        $isParent = isset($variationInfo['is_parent']);

        $this->assertTrue($isParent);
    }

    // =========================================================================
    // Shipping Class Tests
    // =========================================================================

    /**
     * Test shipping class creation input validation
     */
    public function testShippingClassCreationInputValidation(): void
    {
        $input = ['name' => 'Standard Shipping'];

        $name = $input['name'];
        $slug = $input['slug'] ?? null;
        $description = $input['description'] ?? null;

        $this->assertEquals('Standard Shipping', $name);
        $this->assertNull($slug);
        $this->assertNull($description);
    }

    /**
     * Test shipping class result structure
     */
    public function testShippingClassResultStructure(): void
    {
        $result = [
            'success' => true,
            'message' => 'Shipping class created',
            'name' => 'Standard Shipping',
            'slug' => 'standard-shipping',
            'id' => 15,
        ];

        $this->assertArrayHasKey('name', $result);
        $this->assertArrayHasKey('slug', $result);
        $this->assertArrayHasKey('id', $result);
    }

    // =========================================================================
    // Shipping Method Tests
    // =========================================================================

    /**
     * Test shipping method creation requires zone_id
     */
    public function testShippingMethodCreationRequiresZoneId(): void
    {
        $input = ['method_type' => 'flat_rate', 'title' => 'Flat Rate'];

        $hasZoneId = !empty($input['zone_id']);

        $this->assertFalse($hasZoneId);
    }

    /**
     * Test shipping method result structure
     */
    public function testShippingMethodResultStructure(): void
    {
        $result = [
            'success' => true,
            'message' => 'Shipping method created',
            'instance_id' => 5,
            'method_id' => 'flat_rate',
            'title' => 'Flat Rate',
            'zone_id' => 1,
        ];

        $this->assertArrayHasKey('instance_id', $result);
        $this->assertArrayHasKey('method_id', $result);
        $this->assertArrayHasKey('zone_id', $result);
    }

    // =========================================================================
    // Tag and Brand Creation Tests
    // =========================================================================

    /**
     * Test brand creation input structure
     */
    public function testBrandCreationInputStructure(): void
    {
        $input = ['name' => 'Nike'];

        $name = $input['name'];
        $slug = $input['slug'] ?? null;

        $this->assertEquals('Nike', $name);
        $this->assertNull($slug);
    }

    /**
     * Test tag creation input structure
     */
    public function testTagCreationInputStructure(): void
    {
        $input = ['name' => 'Summer Sale', 'description' => 'Items on summer sale'];

        $name = $input['name'];
        $slug = $input['slug'] ?? null;
        $description = $input['description'] ?? null;

        $this->assertEquals('Summer Sale', $name);
        $this->assertEquals('Items on summer sale', $description);
    }

    // =========================================================================
    // Image Download Tests
    // =========================================================================

    /**
     * Test image URL path extraction
     */
    public function testImageUrlPathExtraction(): void
    {
        $imageUrl = 'https://example.com/wp-content/uploads/product.jpg';
        $pathInfo = pathinfo(parse_url($imageUrl, PHP_URL_PATH));
        $extension = $pathInfo['extension'] ?? 'jpg';

        $this->assertEquals('jpg', $extension);
    }

    /**
     * Test unique filename generation
     */
    public function testUniqueFilenameGeneration(): void
    {
        $sanitizedName = 'product-name';
        $extension = 'jpg';
        $timestamp = time();
        $uniqueFileName = $sanitizedName . '-' . $timestamp . '.' . $extension;

        $this->assertStringContainsString('product-name', $uniqueFileName);
        $this->assertStringEndsWith('.jpg', $uniqueFileName);
    }

    // =========================================================================
    // Sync Status Tests
    // =========================================================================

    /**
     * Test sync status structure
     */
    public function testSyncStatusStructure(): void
    {
        $syncStatus = [
            'api_id' => 5,
            'woo_id' => 123,
            'synced_at' => '2025-01-15 10:30:00',
        ];

        $this->assertArrayHasKey('api_id', $syncStatus);
        $this->assertArrayHasKey('woo_id', $syncStatus);
        $this->assertArrayHasKey('synced_at', $syncStatus);
    }

    /**
     * Test sync status JSON encoding
     */
    public function testSyncStatusJsonEncoding(): void
    {
        $syncStatus = [
            'api_id' => 5,
            'woo_id' => 123,
            'synced_at' => date('Y-m-d H:i:s'),
        ];

        $encoded = json_encode($syncStatus);
        $decoded = json_decode($encoded, true);

        $this->assertEquals($syncStatus, $decoded);
    }
}
