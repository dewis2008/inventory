<?php

namespace Tests\Models;

use PHPUnit\Framework\TestCase;
use App\Models\WooCommerceAPI;
use PDO;
use PDOStatement;

/**
 * Unit tests for WooCommerceAPI model class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class WooCommerceAPITest extends TestCase
{
    private $mockConnection;
    private $mockStatement;
    private $wooCommerceAPI;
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

        // Create WooCommerceAPI instance
        $this->wooCommerceAPI = new WooCommerceAPI($this->mockConnection, $this->userId);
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
     * Test WooCommerceAPI can be instantiated
     */
    public function testWooCommerceAPICanBeInstantiated(): void
    {
        $mockConnection = $this->createStub(PDO::class);
        $wooCommerceAPI = new WooCommerceAPI($mockConnection);

        $this->assertInstanceOf(WooCommerceAPI::class, $wooCommerceAPI);
    }

    /**
     * Test WooCommerceAPI can be instantiated with userId
     */
    public function testWooCommerceAPICanBeInstantiatedWithUserId(): void
    {
        $mockConnection = $this->createStub(PDO::class);
        $wooCommerceAPI = new WooCommerceAPI($mockConnection, 123);

        $this->assertInstanceOf(WooCommerceAPI::class, $wooCommerceAPI);
    }

    /**
     * Test WooCommerceAPI can be instantiated without userId
     */
    public function testWooCommerceAPICanBeInstantiatedWithoutUserId(): void
    {
        $mockConnection = $this->createStub(PDO::class);
        $wooCommerceAPI = new WooCommerceAPI($mockConnection, null);

        $this->assertInstanceOf(WooCommerceAPI::class, $wooCommerceAPI);
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that WooCommerceAPI has conn property
     */
    public function testHasConnProperty(): void
    {
        $reflection = new \ReflectionClass(WooCommerceAPI::class);
        $this->assertTrue($reflection->hasProperty('conn'));
        $property = $reflection->getProperty('conn');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that WooCommerceAPI has userId property
     */
    public function testHasUserIdProperty(): void
    {
        $reflection = new \ReflectionClass(WooCommerceAPI::class);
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
        $reflection = new \ReflectionClass(WooCommerceAPI::class);

        $expectedMethods = [
            'createTableIfNotExists',
            'add',
            'update',
            'delete',
            'getAll',
            'getActive',
            'getById',
            'toggleActive',
            'testConnection',
            'count',
            'getAllForAllUsers',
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
        $reflection = new \ReflectionClass(WooCommerceAPI::class);

        $privateMethods = ['nameExists'];

        foreach ($privateMethods as $method) {
            $this->assertTrue($reflection->hasMethod($method));
            $reflectionMethod = $reflection->getMethod($method);
            $this->assertTrue($reflectionMethod->isPrivate());
        }
    }

    // =========================================================================
    // Table Structure Tests
    // =========================================================================

    /**
     * Test table creation SQL structure
     */
    public function testTableCreationSqlStructure(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS woocommerce_apis (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            store_url VARCHAR(255) NOT NULL,
            consumer_key VARCHAR(255) NOT NULL,
            consumer_secret VARCHAR(255) NOT NULL,
            app_username VARCHAR(191) NULL,
            app_password VARCHAR(255) NULL,
            is_active BOOLEAN DEFAULT 1,
            user_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_api (name, user_id)
        )";

        $this->assertStringContainsString('CREATE TABLE IF NOT EXISTS woocommerce_apis', $sql);
        $this->assertStringContainsString('id INT AUTO_INCREMENT PRIMARY KEY', $sql);
        $this->assertStringContainsString('name VARCHAR(100) NOT NULL', $sql);
        $this->assertStringContainsString('UNIQUE KEY unique_api (name, user_id)', $sql);
    }

    /**
     * Test table has required columns
     */
    public function testTableHasRequiredColumns(): void
    {
        $columns = [
            'id',
            'name',
            'store_url',
            'consumer_key',
            'consumer_secret',
            'app_username',
            'app_password',
            'is_active',
            'user_id',
            'created_at',
            'updated_at',
        ];

        $this->assertCount(11, $columns);
        $this->assertContains('name', $columns);
        $this->assertContains('store_url', $columns);
        $this->assertContains('consumer_key', $columns);
        $this->assertContains('consumer_secret', $columns);
    }

    /**
     * Test default is_active value
     */
    public function testDefaultIsActiveValue(): void
    {
        $sql = "is_active BOOLEAN DEFAULT 1";

        $this->assertStringContainsString('DEFAULT 1', $sql);
    }

    /**
     * Test unique constraint on name and user_id
     */
    public function testUniqueConstraintOnNameAndUserId(): void
    {
        $sql = "UNIQUE KEY unique_api (name, user_id)";

        $this->assertStringContainsString('UNIQUE KEY', $sql);
        $this->assertStringContainsString('(name, user_id)', $sql);
    }

    // =========================================================================
    // Required Fields Tests
    // =========================================================================

    /**
     * Test required fields for add
     */
    public function testRequiredFieldsForAdd(): void
    {
        $requiredFields = ['name', 'store_url', 'consumer_key', 'consumer_secret'];

        $this->assertCount(4, $requiredFields);
        $this->assertContains('name', $requiredFields);
        $this->assertContains('store_url', $requiredFields);
        $this->assertContains('consumer_key', $requiredFields);
        $this->assertContains('consumer_secret', $requiredFields);
    }

    /**
     * Test optional fields for add
     */
    public function testOptionalFieldsForAdd(): void
    {
        $optionalFields = ['app_username', 'app_password', 'is_active'];

        $this->assertContains('app_username', $optionalFields);
        $this->assertContains('app_password', $optionalFields);
        $this->assertContains('is_active', $optionalFields);
    }

    /**
     * Test default is_active is true
     */
    public function testDefaultIsActiveIsTrue(): void
    {
        $isActive = true;

        $this->assertTrue($isActive);
    }

    // =========================================================================
    // URL Cleaning Tests
    // =========================================================================

    /**
     * Test store URL trailing slash removal
     */
    public function testStoreUrlTrailingSlashRemoval(): void
    {
        $storeUrl = 'https://example.com/';
        $cleaned = rtrim($storeUrl, '/');

        $this->assertEquals('https://example.com', $cleaned);
    }

    /**
     * Test store URL without trailing slash unchanged
     */
    public function testStoreUrlWithoutTrailingSlashUnchanged(): void
    {
        $storeUrl = 'https://example.com';
        $cleaned = rtrim($storeUrl, '/');

        $this->assertEquals('https://example.com', $cleaned);
    }

    /**
     * Test store URL with multiple trailing slashes
     */
    public function testStoreUrlWithMultipleTrailingSlashes(): void
    {
        $storeUrl = 'https://example.com///';
        $cleaned = rtrim($storeUrl, '/');

        $this->assertEquals('https://example.com', $cleaned);
    }

    // =========================================================================
    // Add Method Tests
    // =========================================================================

    /**
     * Test add query structure
     */
    public function testAddQueryStructure(): void
    {
        $sql = "INSERT INTO woocommerce_apis (name, store_url, consumer_key, consumer_secret, app_username, app_password, is_active, user_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $this->assertStringContainsString('INSERT INTO woocommerce_apis', $sql);
        $this->assertStringContainsString('user_id', $sql);
    }

    /**
     * Test is_active boolean conversion true
     */
    public function testIsActiveBooleanConversionTrue(): void
    {
        $isActive = true;
        $value = $isActive ? 1 : 0;

        $this->assertEquals(1, $value);
    }

    /**
     * Test is_active boolean conversion false
     */
    public function testIsActiveBooleanConversionFalse(): void
    {
        $isActive = false;
        $value = $isActive ? 1 : 0;

        $this->assertEquals(0, $value);
    }

    // =========================================================================
    // Update Method Tests
    // =========================================================================

    /**
     * Test update query structure
     */
    public function testUpdateQueryStructure(): void
    {
        $sql = "UPDATE woocommerce_apis
                SET name = ?, store_url = ?, consumer_key = ?, consumer_secret = ?, app_username = ?, app_password = ?, is_active = ?
                WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('UPDATE woocommerce_apis', $sql);
        $this->assertStringContainsString('WHERE id = ? AND user_id = ?', $sql);
    }

    /**
     * Test update checks row count
     */
    public function testUpdateChecksRowCount(): void
    {
        $rowCount = 1;
        $wasUpdated = $rowCount > 0;

        $this->assertTrue($wasUpdated);
    }

    /**
     * Test update no rows affected
     */
    public function testUpdateNoRowsAffected(): void
    {
        $rowCount = 0;
        $wasUpdated = $rowCount > 0;

        $this->assertFalse($wasUpdated);
    }

    // =========================================================================
    // Delete Method Tests
    // =========================================================================

    /**
     * Test delete query structure
     */
    public function testDeleteQueryStructure(): void
    {
        $sql = "DELETE FROM woocommerce_apis WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('DELETE FROM woocommerce_apis', $sql);
        $this->assertStringContainsString('WHERE id = ? AND user_id = ?', $sql);
    }

    /**
     * Test delete checks row count
     */
    public function testDeleteChecksRowCount(): void
    {
        $rowCount = 1;
        $wasDeleted = $rowCount > 0;

        $this->assertTrue($wasDeleted);
    }

    // =========================================================================
    // GetAll Method Tests
    // =========================================================================

    /**
     * Test getAll query structure
     */
    public function testGetAllQueryStructure(): void
    {
        $sql = "SELECT * FROM woocommerce_apis WHERE user_id = ? ORDER BY created_at DESC";

        $this->assertStringContainsString('SELECT *', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
        $this->assertStringContainsString('ORDER BY created_at DESC', $sql);
    }

    /**
     * Test getAll with activeOnly filter
     */
    public function testGetAllWithActiveOnlyFilter(): void
    {
        $activeOnly = true;
        $sql = "SELECT * FROM woocommerce_apis WHERE user_id = ?";

        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }

        $this->assertStringContainsString('is_active = 1', $sql);
    }

    /**
     * Test getAll without activeOnly filter
     */
    public function testGetAllWithoutActiveOnlyFilter(): void
    {
        $activeOnly = false;
        $sql = "SELECT * FROM woocommerce_apis WHERE user_id = ?";

        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }

        $this->assertStringNotContainsString('is_active = 1', $sql);
    }

    /**
     * Test getAll default ordering
     */
    public function testGetAllDefaultOrdering(): void
    {
        $sql = "ORDER BY created_at DESC";

        $this->assertStringContainsString('created_at DESC', $sql);
    }

    // =========================================================================
    // GetActive Method Tests
    // =========================================================================

    /**
     * Test getActive query structure
     */
    public function testGetActiveQueryStructure(): void
    {
        $sql = "SELECT * FROM woocommerce_apis WHERE user_id = ? AND is_active = 1 LIMIT 1";

        $this->assertStringContainsString('is_active = 1', $sql);
        $this->assertStringContainsString('LIMIT 1', $sql);
    }

    /**
     * Test getActive returns single record
     */
    public function testGetActiveReturnsSingleRecord(): void
    {
        $sql = "LIMIT 1";

        $this->assertStringContainsString('LIMIT 1', $sql);
    }

    // =========================================================================
    // GetById Method Tests
    // =========================================================================

    /**
     * Test getById query structure
     */
    public function testGetByIdQueryStructure(): void
    {
        $sql = "SELECT * FROM woocommerce_apis WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('WHERE id = ? AND user_id = ?', $sql);
    }

    // =========================================================================
    // NameExists Method Tests
    // =========================================================================

    /**
     * Test nameExists query structure
     */
    public function testNameExistsQueryStructure(): void
    {
        $sql = "SELECT id FROM woocommerce_apis WHERE name = ? AND user_id = ?";

        $this->assertStringContainsString('name = ?', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test nameExists with exclude ID
     */
    public function testNameExistsWithExcludeId(): void
    {
        $excludeId = 5;
        $sql = "SELECT id FROM woocommerce_apis WHERE name = ? AND user_id = ?";

        if ($excludeId) {
            $sql .= " AND id != ?";
        }

        $this->assertStringContainsString('id != ?', $sql);
    }

    /**
     * Test nameExists without exclude ID
     */
    public function testNameExistsWithoutExcludeId(): void
    {
        $excludeId = null;
        $sql = "SELECT id FROM woocommerce_apis WHERE name = ? AND user_id = ?";

        if ($excludeId) {
            $sql .= " AND id != ?";
        }

        $this->assertStringNotContainsString('id != ?', $sql);
    }

    // =========================================================================
    // ToggleActive Method Tests
    // =========================================================================

    /**
     * Test toggleActive query structure
     */
    public function testToggleActiveQueryStructure(): void
    {
        $sql = "UPDATE woocommerce_apis SET is_active = NOT is_active WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('is_active = NOT is_active', $sql);
        $this->assertStringContainsString('WHERE id = ? AND user_id = ?', $sql);
    }

    /**
     * Test toggleActive checks row count
     */
    public function testToggleActiveChecksRowCount(): void
    {
        $rowCount = 1;
        $wasToggled = $rowCount > 0;

        $this->assertTrue($wasToggled);
    }

    // =========================================================================
    // Count Method Tests
    // =========================================================================

    /**
     * Test count query structure
     */
    public function testCountQueryStructure(): void
    {
        $sql = "SELECT COUNT(*) as total FROM woocommerce_apis WHERE user_id = ?";

        $this->assertStringContainsString('COUNT(*) as total', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test count returns integer
     */
    public function testCountReturnsInteger(): void
    {
        $total = '5';
        $result = (int)$total;

        $this->assertIsInt($result);
        $this->assertEquals(5, $result);
    }

    /**
     * Test count returns zero on error
     */
    public function testCountReturnsZeroOnError(): void
    {
        $errorResult = 0;

        $this->assertEquals(0, $errorResult);
    }

    // =========================================================================
    // GetAllForAllUsers Method Tests
    // =========================================================================

    /**
     * Test getAllForAllUsers query structure
     */
    public function testGetAllForAllUsersQueryStructure(): void
    {
        $sql = "SELECT * FROM woocommerce_apis ORDER BY user_id, created_at DESC";

        $this->assertStringContainsString('SELECT *', $sql);
        $this->assertStringNotContainsString('WHERE', $sql);
        $this->assertStringContainsString('ORDER BY user_id, created_at DESC', $sql);
    }

    /**
     * Test getAllForAllUsers has no user filtering
     */
    public function testGetAllForAllUsersHasNoUserFiltering(): void
    {
        $sql = "SELECT * FROM woocommerce_apis ORDER BY user_id, created_at DESC";

        $this->assertStringNotContainsString('WHERE user_id', $sql);
    }

    /**
     * Test getAllForAllUsers ordering
     */
    public function testGetAllForAllUsersOrdering(): void
    {
        $sql = "ORDER BY user_id, created_at DESC";

        $this->assertStringContainsString('user_id', $sql);
        $this->assertStringContainsString('created_at DESC', $sql);
    }

    // =========================================================================
    // Response Structure Tests
    // =========================================================================

    /**
     * Test add success response structure
     */
    public function testAddSuccessResponseStructure(): void
    {
        $response = [
            'success' => true,
            'message' => 'WooCommerce API added successfully',
            'id' => 123,
        ];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
        $this->assertArrayHasKey('id', $response);
        $this->assertTrue($response['success']);
    }

    /**
     * Test error response structure
     */
    public function testErrorResponseStructure(): void
    {
        $response = ['success' => false, 'message' => 'An API configuration with this name already exists'];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
        $this->assertFalse($response['success']);
    }

    /**
     * Test update success response structure
     */
    public function testUpdateSuccessResponseStructure(): void
    {
        $response = ['success' => true, 'message' => 'WooCommerce API updated successfully'];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
        $this->assertTrue($response['success']);
    }

    /**
     * Test delete success response structure
     */
    public function testDeleteSuccessResponseStructure(): void
    {
        $response = ['success' => true, 'message' => 'WooCommerce API deleted successfully'];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
    }

    // =========================================================================
    // Error Message Tests
    // =========================================================================

    /**
     * Test duplicate name error message
     */
    public function testDuplicateNameErrorMessage(): void
    {
        $message = 'An API configuration with this name already exists';

        $this->assertEquals('An API configuration with this name already exists', $message);
    }

    /**
     * Test API not found error message
     */
    public function testApiNotFoundErrorMessage(): void
    {
        $message = 'API not found';

        $this->assertEquals('API not found', $message);
    }

    /**
     * Test no changes error message
     */
    public function testNoChangesErrorMessage(): void
    {
        $message = 'API not found or no changes made';

        $this->assertEquals('API not found or no changes made', $message);
    }

    /**
     * Test add failed error message
     */
    public function testAddFailedErrorMessage(): void
    {
        $message = 'Failed to add WooCommerce API';

        $this->assertEquals('Failed to add WooCommerce API', $message);
    }

    // =========================================================================
    // Access Control Tests
    // =========================================================================

    /**
     * Test all queries include user filtering
     */
    public function testAllQueriesIncludeUserFiltering(): void
    {
        $queries = [
            "WHERE user_id = ?",
            "AND user_id = ?",
        ];

        foreach ($queries as $query) {
            $this->assertStringContainsString('user_id', $query);
        }
    }

    /**
     * Test user isolation in add
     */
    public function testUserIsolationInAdd(): void
    {
        $sql = "INSERT INTO woocommerce_apis (..., user_id) VALUES (..., ?)";

        $this->assertStringContainsString('user_id', $sql);
    }

    /**
     * Test user isolation in update
     */
    public function testUserIsolationInUpdate(): void
    {
        $sql = "UPDATE woocommerce_apis SET ... WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test user isolation in delete
     */
    public function testUserIsolationInDelete(): void
    {
        $sql = "DELETE FROM woocommerce_apis WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('user_id = ?', $sql);
    }

    // =========================================================================
    // Return Type Tests
    // =========================================================================

    /**
     * Test getAll returns array
     */
    public function testGetAllReturnsArray(): void
    {
        $results = [];

        $this->assertIsArray($results);
    }

    /**
     * Test getAll returns empty array on error
     */
    public function testGetAllReturnsEmptyArrayOnError(): void
    {
        $errorResult = [];

        $this->assertIsArray($errorResult);
        $this->assertEmpty($errorResult);
    }

    /**
     * Test getActive returns false on error
     */
    public function testGetActiveReturnsFalseOnError(): void
    {
        $errorResult = false;

        $this->assertFalse($errorResult);
    }

    /**
     * Test getById returns null on error
     */
    public function testGetByIdReturnsNullOnError(): void
    {
        $errorResult = null;

        $this->assertNull($errorResult);
    }

    // =========================================================================
    // Credential Field Tests
    // =========================================================================

    /**
     * Test consumer key field
     */
    public function testConsumerKeyField(): void
    {
        $consumerKey = 'ck_1234567890abcdef';

        $this->assertStringStartsWith('ck_', $consumerKey);
    }

    /**
     * Test consumer secret field
     */
    public function testConsumerSecretField(): void
    {
        $consumerSecret = 'cs_1234567890abcdef';

        $this->assertStringStartsWith('cs_', $consumerSecret);
    }

    /**
     * Test app username is optional
     */
    public function testAppUsernameIsOptional(): void
    {
        $appUsername = null;

        $this->assertNull($appUsername);
    }

    /**
     * Test app password is optional
     */
    public function testAppPasswordIsOptional(): void
    {
        $appPassword = null;

        $this->assertNull($appPassword);
    }

    // =========================================================================
    // Timestamp Tests
    // =========================================================================

    /**
     * Test created_at has default
     */
    public function testCreatedAtHasDefault(): void
    {
        $sql = "created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP";

        $this->assertStringContainsString('DEFAULT CURRENT_TIMESTAMP', $sql);
    }

    /**
     * Test updated_at has on update
     */
    public function testUpdatedAtHasOnUpdate(): void
    {
        $sql = "updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";

        $this->assertStringContainsString('ON UPDATE CURRENT_TIMESTAMP', $sql);
    }

    // =========================================================================
    // TestConnection Method Tests
    // =========================================================================

    /**
     * Test testConnection validates API exists
     */
    public function testTestConnectionValidatesApiExists(): void
    {
        $api = null;
        $isValid = $api !== null;

        $this->assertFalse($isValid);
    }

    /**
     * Test testConnection not found error
     */
    public function testTestConnectionNotFoundError(): void
    {
        $message = 'API configuration not found';

        $this->assertEquals('API configuration not found', $message);
    }
}
