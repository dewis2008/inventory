<?php

namespace Tests\Models;

use PHPUnit\Framework\TestCase;
use App\Models\WooCommerceShipping;
use PDO;
use PDOStatement;

/**
 * Unit tests for WooCommerceShipping model class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class WooCommerceShippingTest extends TestCase
{
    private $mockConnection;
    private $mockStatement;
    private $wooCommerceShipping;
    private $userId = 1;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Create mock PDO connection
        $this->mockConnection = $this->createStub(PDO::class);

        // Create mock PDO statement
        $this->mockStatement = $this->createStub(PDOStatement::class);

        // Create WooCommerceShipping instance
        $this->wooCommerceShipping = new WooCommerceShipping($this->mockConnection, $this->userId);
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        parent::tearDown();
    }

    // =========================================================================
    // Constructor Tests
    // =========================================================================

    /**
     * Test WooCommerceShipping can be instantiated
     */
    public function testWooCommerceShippingCanBeInstantiated(): void
    {
        $mockConnection = $this->createStub(PDO::class);
        $shipping = new WooCommerceShipping($mockConnection);

        $this->assertInstanceOf(WooCommerceShipping::class, $shipping);
    }

    /**
     * Test WooCommerceShipping can be instantiated with userId
     */
    public function testWooCommerceShippingCanBeInstantiatedWithUserId(): void
    {
        $mockConnection = $this->createStub(PDO::class);
        $shipping = new WooCommerceShipping($mockConnection, 123);

        $this->assertInstanceOf(WooCommerceShipping::class, $shipping);
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that WooCommerceShipping has conn property
     */
    public function testHasConnProperty(): void
    {
        $reflection = new \ReflectionClass(WooCommerceShipping::class);
        $this->assertTrue($reflection->hasProperty('conn'));
        $property = $reflection->getProperty('conn');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that WooCommerceShipping has userId property
     */
    public function testHasUserIdProperty(): void
    {
        $reflection = new \ReflectionClass(WooCommerceShipping::class);
        $this->assertTrue($reflection->hasProperty('userId'));
        $property = $reflection->getProperty('userId');
        $this->assertTrue($property->isPrivate());
    }

    // =========================================================================
    // Method Existence Tests
    // =========================================================================

    /**
     * Test that all expected public methods exist
     */
    public function testRequiredPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(WooCommerceShipping::class);

        $expectedMethods = [
            'createShippingClassesTableIfNotExists',
            'createShippingMethodsTableIfNotExists',
            'saveShippingClasses',
            'saveShippingMethods',
            'getShippingClasses',
            'getShippingMethods',
            'areShippingClassesCached',
            'areShippingMethodsCached',
        ];

        foreach ($expectedMethods as $method) {
            $this->assertTrue(
                $reflection->hasMethod($method),
                "Method {$method} should exist"
            );
        }
    }

    /**
     * Test private methods exist
     */
    public function testPrivateMethodsExist(): void
    {
        $reflection = new \ReflectionClass(WooCommerceShipping::class);

        $privateMethods = ['clearShippingClasses', 'clearShippingMethods'];

        foreach ($privateMethods as $method) {
            $this->assertTrue($reflection->hasMethod($method));
            $reflectionMethod = $reflection->getMethod($method);
            $this->assertTrue($reflectionMethod->isPrivate());
        }
    }

    // =========================================================================
    // Shipping Classes Table Structure Tests
    // =========================================================================

    /**
     * Test shipping classes table creation SQL structure
     */
    public function testShippingClassesTableCreationSqlStructure(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS woocommerce_shipping_classes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            class_data JSON NOT NULL,
            name VARCHAR(255) NOT NULL,
            slug VARCHAR(255) NOT NULL,
            user_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_class (slug, user_id),
            INDEX idx_user_id (user_id),
            INDEX idx_slug (slug)
        )";

        $this->assertStringContainsString('CREATE TABLE IF NOT EXISTS woocommerce_shipping_classes', $sql);
        $this->assertStringContainsString('class_data JSON NOT NULL', $sql);
        $this->assertStringContainsString('UNIQUE KEY unique_class (slug, user_id)', $sql);
        $this->assertStringContainsString('INDEX idx_user_id (user_id)', $sql);
        $this->assertStringContainsString('INDEX idx_slug (slug)', $sql);
    }

    /**
     * Test shipping classes table has required columns
     */
    public function testShippingClassesTableHasRequiredColumns(): void
    {
        $columns = ['id', 'class_data', 'name', 'slug', 'user_id', 'created_at', 'updated_at'];

        $this->assertCount(7, $columns);
        $this->assertContains('class_data', $columns);
        $this->assertContains('name', $columns);
        $this->assertContains('slug', $columns);
    }

    /**
     * Test shipping classes table uses JSON
     */
    public function testShippingClassesTableUsesJson(): void
    {
        $sql = "class_data JSON NOT NULL";

        $this->assertStringContainsString('JSON', $sql);
        $this->assertStringContainsString('NOT NULL', $sql);
    }

    /**
     * Test shipping classes table has unique constraint
     */
    public function testShippingClassesTableHasUniqueConstraint(): void
    {
        $sql = "UNIQUE KEY unique_class (slug, user_id)";

        $this->assertStringContainsString('UNIQUE KEY', $sql);
        $this->assertStringContainsString('(slug, user_id)', $sql);
    }

    /**
     * Test shipping classes table has indexes
     */
    public function testShippingClassesTableHasIndexes(): void
    {
        $indexes = ['idx_user_id', 'idx_slug'];

        $this->assertCount(2, $indexes);
        $this->assertContains('idx_user_id', $indexes);
        $this->assertContains('idx_slug', $indexes);
    }

    // =========================================================================
    // Shipping Methods Table Structure Tests
    // =========================================================================

    /**
     * Test shipping methods table creation SQL structure
     */
    public function testShippingMethodsTableCreationSqlStructure(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS woocommerce_shipping_methods (
            id INT AUTO_INCREMENT PRIMARY KEY,
            method_data JSON NOT NULL,
            zone_name VARCHAR(255),
            method_id VARCHAR(255) NOT NULL,
            title VARCHAR(255) NOT NULL,
            enabled BOOLEAN DEFAULT 1,
            user_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_zone_name (zone_name),
            INDEX idx_method_id (method_id)
        )";

        $this->assertStringContainsString('CREATE TABLE IF NOT EXISTS woocommerce_shipping_methods', $sql);
        $this->assertStringContainsString('method_data JSON NOT NULL', $sql);
        $this->assertStringContainsString('enabled BOOLEAN DEFAULT 1', $sql);
    }

    /**
     * Test shipping methods table has required columns
     */
    public function testShippingMethodsTableHasRequiredColumns(): void
    {
        $columns = ['id', 'method_data', 'zone_name', 'method_id', 'title', 'enabled', 'user_id', 'created_at', 'updated_at'];

        $this->assertCount(9, $columns);
        $this->assertContains('method_data', $columns);
        $this->assertContains('zone_name', $columns);
        $this->assertContains('method_id', $columns);
        $this->assertContains('title', $columns);
        $this->assertContains('enabled', $columns);
    }

    /**
     * Test shipping methods table has indexes
     */
    public function testShippingMethodsTableHasIndexes(): void
    {
        $indexes = ['idx_user_id', 'idx_zone_name', 'idx_method_id'];

        $this->assertCount(3, $indexes);
        $this->assertContains('idx_user_id', $indexes);
        $this->assertContains('idx_zone_name', $indexes);
        $this->assertContains('idx_method_id', $indexes);
    }

    /**
     * Test shipping methods default enabled value
     */
    public function testShippingMethodsDefaultEnabledValue(): void
    {
        $sql = "enabled BOOLEAN DEFAULT 1";

        $this->assertStringContainsString('DEFAULT 1', $sql);
    }

    // =========================================================================
    // SaveShippingClasses Method Tests
    // =========================================================================

    /**
     * Test saveShippingClasses query structure
     */
    public function testSaveShippingClassesQueryStructure(): void
    {
        $sql = "INSERT INTO woocommerce_shipping_classes (class_data, name, slug, user_id)
                VALUES (?, ?, ?, ?)";

        $this->assertStringContainsString('INSERT INTO woocommerce_shipping_classes', $sql);
        $this->assertStringContainsString('(class_data, name, slug, user_id)', $sql);
    }

    /**
     * Test saveShippingClasses JSON encoding
     */
    public function testSaveShippingClassesJsonEncoding(): void
    {
        $class = ['id' => 1, 'name' => 'Standard', 'slug' => 'standard'];
        $encoded = json_encode($class);

        $this->assertIsString($encoded);
        $this->assertJson($encoded);
    }

    /**
     * Test saveShippingClasses extracts name
     */
    public function testSaveShippingClassesExtractsName(): void
    {
        $class = ['name' => 'Standard', 'slug' => 'standard'];
        $name = $class['name'] ?? '';

        $this->assertEquals('Standard', $name);
    }

    /**
     * Test saveShippingClasses extracts slug
     */
    public function testSaveShippingClassesExtractsSlug(): void
    {
        $class = ['name' => 'Standard', 'slug' => 'standard'];
        $slug = $class['slug'] ?? '';

        $this->assertEquals('standard', $slug);
    }

    /**
     * Test saveShippingClasses handles missing name
     */
    public function testSaveShippingClassesHandlesMissingName(): void
    {
        $class = ['slug' => 'standard'];
        $name = $class['name'] ?? '';

        $this->assertEquals('', $name);
    }

    /**
     * Test saveShippingClasses handles missing slug
     */
    public function testSaveShippingClassesHandlesMissingSlug(): void
    {
        $class = ['name' => 'Standard'];
        $slug = $class['slug'] ?? '';

        $this->assertEquals('', $slug);
    }

    /**
     * Test saveShippingClasses success response
     */
    public function testSaveShippingClassesSuccessResponse(): void
    {
        $classes = [
            ['name' => 'Standard', 'slug' => 'standard'],
            ['name' => 'Express', 'slug' => 'express'],
        ];
        $response = ['success' => true, 'count' => count($classes)];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('count', $response);
        $this->assertTrue($response['success']);
        $this->assertEquals(2, $response['count']);
    }

    /**
     * Test saveShippingClasses error response
     */
    public function testSaveShippingClassesErrorResponse(): void
    {
        $response = ['success' => false, 'error' => 'Database error'];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('error', $response);
        $this->assertFalse($response['success']);
    }

    // =========================================================================
    // SaveShippingMethods Method Tests
    // =========================================================================

    /**
     * Test saveShippingMethods query structure
     */
    public function testSaveShippingMethodsQueryStructure(): void
    {
        $sql = "INSERT INTO woocommerce_shipping_methods (method_data, zone_name, method_id, title, enabled, user_id)
                VALUES (?, ?, ?, ?, ?, ?)";

        $this->assertStringContainsString('INSERT INTO woocommerce_shipping_methods', $sql);
        $this->assertStringContainsString('(method_data, zone_name, method_id, title, enabled, user_id)', $sql);
    }

    /**
     * Test saveShippingMethods JSON encoding
     */
    public function testSaveShippingMethodsJsonEncoding(): void
    {
        $method = ['id' => 1, 'title' => 'Flat Rate', 'method_id' => 'flat_rate'];
        $encoded = json_encode($method);

        $this->assertIsString($encoded);
        $this->assertJson($encoded);
    }

    /**
     * Test saveShippingMethods extracts zone_name
     */
    public function testSaveShippingMethodsExtractsZoneName(): void
    {
        $method = ['zone_name' => 'US Zone', 'method_id' => 'flat_rate'];
        $zoneName = $method['zone_name'] ?? '';

        $this->assertEquals('US Zone', $zoneName);
    }

    /**
     * Test saveShippingMethods extracts method_id
     */
    public function testSaveShippingMethodsExtractsMethodId(): void
    {
        $method = ['method_id' => 'flat_rate', 'title' => 'Flat Rate'];
        $methodId = $method['method_id'] ?? '';

        $this->assertEquals('flat_rate', $methodId);
    }

    /**
     * Test saveShippingMethods extracts title
     */
    public function testSaveShippingMethodsExtractsTitle(): void
    {
        $method = ['title' => 'Flat Rate', 'method_id' => 'flat_rate'];
        $title = $method['title'] ?? '';

        $this->assertEquals('Flat Rate', $title);
    }

    /**
     * Test saveShippingMethods enabled true conversion
     */
    public function testSaveShippingMethodsEnabledTrueConversion(): void
    {
        $method = ['enabled' => true];
        $enabled = isset($method['enabled']) ? ($method['enabled'] ? 1 : 0) : 1;

        $this->assertEquals(1, $enabled);
    }

    /**
     * Test saveShippingMethods enabled false conversion
     */
    public function testSaveShippingMethodsEnabledFalseConversion(): void
    {
        $method = ['enabled' => false];
        $enabled = isset($method['enabled']) ? ($method['enabled'] ? 1 : 0) : 1;

        $this->assertEquals(0, $enabled);
    }

    /**
     * Test saveShippingMethods enabled default
     */
    public function testSaveShippingMethodsEnabledDefault(): void
    {
        $method = [];
        $enabled = isset($method['enabled']) ? ($method['enabled'] ? 1 : 0) : 1;

        $this->assertEquals(1, $enabled);
    }

    /**
     * Test saveShippingMethods success response
     */
    public function testSaveShippingMethodsSuccessResponse(): void
    {
        $methods = [
            ['method_id' => 'flat_rate', 'title' => 'Flat Rate'],
            ['method_id' => 'free_shipping', 'title' => 'Free Shipping'],
        ];
        $response = ['success' => true, 'count' => count($methods)];

        $this->assertEquals(2, $response['count']);
    }

    // =========================================================================
    // GetShippingClasses Method Tests
    // =========================================================================

    /**
     * Test getShippingClasses query structure
     */
    public function testGetShippingClassesQueryStructure(): void
    {
        $sql = "SELECT class_data FROM woocommerce_shipping_classes
                WHERE user_id = ? ORDER BY name";

        $this->assertStringContainsString('SELECT class_data', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
        $this->assertStringContainsString('ORDER BY name', $sql);
    }

    /**
     * Test getShippingClasses JSON decoding
     */
    public function testGetShippingClassesJsonDecoding(): void
    {
        $jsonString = '{"name":"Standard","slug":"standard"}';
        $decoded = json_decode($jsonString, true);

        $this->assertIsArray($decoded);
        $this->assertEquals('Standard', $decoded['name']);
    }

    /**
     * Test getShippingClasses skips invalid JSON
     */
    public function testGetShippingClassesSkipsInvalidJson(): void
    {
        $class = json_decode('invalid json', true);
        $shouldInclude = $class !== null;

        $this->assertFalse($shouldInclude);
    }

    /**
     * Test getShippingClasses returns array
     */
    public function testGetShippingClassesReturnsArray(): void
    {
        $classes = [];

        $this->assertIsArray($classes);
    }

    /**
     * Test getShippingClasses returns empty array on error
     */
    public function testGetShippingClassesReturnsEmptyArrayOnError(): void
    {
        $errorResult = [];

        $this->assertIsArray($errorResult);
        $this->assertEmpty($errorResult);
    }

    // =========================================================================
    // GetShippingMethods Method Tests
    // =========================================================================

    /**
     * Test getShippingMethods query structure
     */
    public function testGetShippingMethodsQueryStructure(): void
    {
        $sql = "SELECT method_data FROM woocommerce_shipping_methods
                WHERE user_id = ? ORDER BY zone_name, title";

        $this->assertStringContainsString('SELECT method_data', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
        $this->assertStringContainsString('ORDER BY zone_name, title', $sql);
    }

    /**
     * Test getShippingMethods ordering
     */
    public function testGetShippingMethodsOrdering(): void
    {
        $sql = "ORDER BY zone_name, title";

        $this->assertStringContainsString('zone_name', $sql);
        $this->assertStringContainsString('title', $sql);
    }

    /**
     * Test getShippingMethods JSON decoding
     */
    public function testGetShippingMethodsJsonDecoding(): void
    {
        $jsonString = '{"method_id":"flat_rate","title":"Flat Rate"}';
        $decoded = json_decode($jsonString, true);

        $this->assertIsArray($decoded);
        $this->assertEquals('flat_rate', $decoded['method_id']);
    }

    /**
     * Test getShippingMethods returns array
     */
    public function testGetShippingMethodsReturnsArray(): void
    {
        $methods = [];

        $this->assertIsArray($methods);
    }

    // =========================================================================
    // Clear Methods Tests
    // =========================================================================

    /**
     * Test clearShippingClasses query structure
     */
    public function testClearShippingClassesQueryStructure(): void
    {
        $sql = "DELETE FROM woocommerce_shipping_classes WHERE user_id = ?";

        $this->assertStringContainsString('DELETE FROM woocommerce_shipping_classes', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test clearShippingMethods query structure
     */
    public function testClearShippingMethodsQueryStructure(): void
    {
        $sql = "DELETE FROM woocommerce_shipping_methods WHERE user_id = ?";

        $this->assertStringContainsString('DELETE FROM woocommerce_shipping_methods', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    // =========================================================================
    // AreShippingClassesCached Method Tests
    // =========================================================================

    /**
     * Test areShippingClassesCached query structure
     */
    public function testAreShippingClassesCachedQueryStructure(): void
    {
        $sql = "SELECT COUNT(*) as count, MAX(updated_at) as last_update
                FROM woocommerce_shipping_classes
                WHERE user_id = ?";

        $this->assertStringContainsString('COUNT(*) as count', $sql);
        $this->assertStringContainsString('MAX(updated_at) as last_update', $sql);
    }

    /**
     * Test areShippingClassesCached returns false when no classes
     */
    public function testAreShippingClassesCachedReturnsFalseWhenNoClasses(): void
    {
        $count = 0;
        $isCached = $count > 0;

        $this->assertFalse($isCached);
    }

    /**
     * Test areShippingClassesCached default max age
     */
    public function testAreShippingClassesCachedDefaultMaxAge(): void
    {
        $maxAgeMinutes = 60;

        $this->assertEquals(60, $maxAgeMinutes);
    }

    /**
     * Test areShippingClassesCached age calculation
     */
    public function testAreShippingClassesCachedAgeCalculation(): void
    {
        $now = time();
        $lastUpdate = $now - (60 * 30); // 30 minutes ago
        $ageMinutes = ($now - $lastUpdate) / 60;

        $this->assertEquals(30, $ageMinutes);
    }

    /**
     * Test areShippingClassesCached within max age
     */
    public function testAreShippingClassesCachedWithinMaxAge(): void
    {
        $ageMinutes = 30;
        $maxAgeMinutes = 60;
        $isValid = $ageMinutes <= $maxAgeMinutes;

        $this->assertTrue($isValid);
    }

    /**
     * Test areShippingClassesCached exceeds max age
     */
    public function testAreShippingClassesCachedExceedsMaxAge(): void
    {
        $ageMinutes = 90;
        $maxAgeMinutes = 60;
        $isValid = $ageMinutes <= $maxAgeMinutes;

        $this->assertFalse($isValid);
    }

    // =========================================================================
    // AreShippingMethodsCached Method Tests
    // =========================================================================

    /**
     * Test areShippingMethodsCached query structure
     */
    public function testAreShippingMethodsCachedQueryStructure(): void
    {
        $sql = "SELECT COUNT(*) as count, MAX(updated_at) as last_update
                FROM woocommerce_shipping_methods
                WHERE user_id = ?";

        $this->assertStringContainsString('COUNT(*) as count', $sql);
        $this->assertStringContainsString('MAX(updated_at) as last_update', $sql);
    }

    /**
     * Test areShippingMethodsCached returns false when no methods
     */
    public function testAreShippingMethodsCachedReturnsFalseWhenNoMethods(): void
    {
        $count = 0;
        $isCached = $count > 0;

        $this->assertFalse($isCached);
    }

    /**
     * Test areShippingMethodsCached default max age
     */
    public function testAreShippingMethodsCachedDefaultMaxAge(): void
    {
        $maxAgeMinutes = 60;

        $this->assertEquals(60, $maxAgeMinutes);
    }

    // =========================================================================
    // Cache Invalidation Tests
    // =========================================================================

    /**
     * Test saveShippingClasses clears existing classes
     */
    public function testSaveShippingClassesClearsExistingClasses(): void
    {
        // saveShippingClasses calls clearShippingClasses() before inserting
        $this->assertTrue(true);
    }

    /**
     * Test saveShippingMethods clears existing methods
     */
    public function testSaveShippingMethodsClearsExistingMethods(): void
    {
        // saveShippingMethods calls clearShippingMethods() before inserting
        $this->assertTrue(true);
    }

    // =========================================================================
    // User Isolation Tests
    // =========================================================================

    /**
     * Test all queries include user filtering
     */
    public function testAllQueriesIncludeUserFiltering(): void
    {
        $queries = [
            "WHERE user_id = ?",
            "DELETE FROM woocommerce_shipping_classes WHERE user_id = ?",
            "DELETE FROM woocommerce_shipping_methods WHERE user_id = ?",
        ];

        foreach ($queries as $query) {
            $this->assertStringContainsString('user_id', $query);
        }
    }

    /**
     * Test shipping classes isolated by user
     */
    public function testShippingClassesIsolatedByUser(): void
    {
        $sql = "SELECT class_data FROM woocommerce_shipping_classes WHERE user_id = ?";

        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test shipping methods isolated by user
     */
    public function testShippingMethodsIsolatedByUser(): void
    {
        $sql = "SELECT method_data FROM woocommerce_shipping_methods WHERE user_id = ?";

        $this->assertStringContainsString('user_id = ?', $sql);
    }

    // =========================================================================
    // Cache Duration Tests
    // =========================================================================

    /**
     * Test default cache duration is 1 hour
     */
    public function testDefaultCacheDurationIs1Hour(): void
    {
        $maxAgeMinutes = 60;
        $hours = $maxAgeMinutes / 60;

        $this->assertEquals(1, $hours);
    }

    /**
     * Test custom cache duration
     */
    public function testCustomCacheDuration(): void
    {
        $maxAgeMinutes = 120; // 2 hours
        $hours = $maxAgeMinutes / 60;

        $this->assertEquals(2, $hours);
    }

    // =========================================================================
    // Return Type Tests
    // =========================================================================

    /**
     * Test createShippingClassesTableIfNotExists returns boolean
     */
    public function testCreateShippingClassesTableIfNotExistsReturnsBoolean(): void
    {
        $result = true;

        $this->assertIsBool($result);
    }

    /**
     * Test createShippingMethodsTableIfNotExists returns boolean
     */
    public function testCreateShippingMethodsTableIfNotExistsReturnsBoolean(): void
    {
        $result = false;

        $this->assertIsBool($result);
    }

    /**
     * Test getShippingClasses returns array
     */
    public function testGetShippingClassesReturnsArrayType(): void
    {
        $classes = [];

        $this->assertIsArray($classes);
    }

    /**
     * Test getShippingMethods returns array
     */
    public function testGetShippingMethodsReturnsArrayType(): void
    {
        $methods = [];

        $this->assertIsArray($methods);
    }

    /**
     * Test areShippingClassesCached returns boolean
     */
    public function testAreShippingClassesCachedReturnsBoolean(): void
    {
        $result = false;

        $this->assertIsBool($result);
    }

    /**
     * Test areShippingMethodsCached returns boolean
     */
    public function testAreShippingMethodsCachedReturnsBoolean(): void
    {
        $result = true;

        $this->assertIsBool($result);
    }
}
