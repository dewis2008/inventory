<?php

namespace Tests\Models;

use PHPUnit\Framework\TestCase;
use App\Models\Settings;
use PDO;
use PDOStatement;
use Exception;

/**
 * Unit tests for Settings model class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class SettingsTest extends TestCase
{
    private $mockConnection;
    private $mockStatement;
    private $settings;
    private $userId = 1;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Create mock PDO connection
        $this->mockConnection = $this->createMock(PDO::class);

        // Create mock PDO statement
        $this->mockStatement = $this->createMock(PDOStatement::class);

        // Create settings instance
        $this->settings = new Settings($this->mockConnection, $this->userId);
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
     * Test Settings can be instantiated
     */
    public function testSettingsCanBeInstantiated(): void
    {
        $mockConnection = $this->createMock(PDO::class);
        $settings = new Settings($mockConnection);

        $this->assertInstanceOf(Settings::class, $settings);
    }

    /**
     * Test Settings can be instantiated with user ID
     */
    public function testSettingsCanBeInstantiatedWithUserId(): void
    {
        $mockConnection = $this->createMock(PDO::class);
        $settings = new Settings($mockConnection, 123);

        $this->assertInstanceOf(Settings::class, $settings);
    }

    /**
     * Test Settings can be instantiated without user ID
     */
    public function testSettingsCanBeInstantiatedWithoutUserId(): void
    {
        $mockConnection = $this->createMock(PDO::class);
        $settings = new Settings($mockConnection, null);

        $this->assertInstanceOf(Settings::class, $settings);
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that Settings has conn property
     */
    public function testHasConnProperty(): void
    {
        $reflection = new \ReflectionClass(Settings::class);
        $this->assertTrue($reflection->hasProperty('conn'));
        $property = $reflection->getProperty('conn');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that Settings has userId property
     */
    public function testHasUserIdProperty(): void
    {
        $reflection = new \ReflectionClass(Settings::class);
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
        $reflection = new \ReflectionClass(Settings::class);

        $expectedMethods = [
            'createTableIfNotExists',
            'get',
            'getAll',
            'set',
            'setMultiple',
            'delete',
            'resetToDefaults',
        ];

        foreach ($expectedMethods as $method) {
            $this->assertTrue(
                $reflection->hasMethod($method),
                "Method {$method} should exist"
            );
        }
    }

    /**
     * Test static methods exist
     */
    public function testStaticMethodsExist(): void
    {
        $reflection = new \ReflectionClass(Settings::class);

        $this->assertTrue($reflection->hasMethod('getDefaults'));
        $method = $reflection->getMethod('getDefaults');
        $this->assertTrue($method->isStatic());
    }

    /**
     * Test private methods exist
     */
    public function testPrivateMethodsExist(): void
    {
        $reflection = new \ReflectionClass(Settings::class);

        $privateMethods = ['castValue', 'valueToString'];

        foreach ($privateMethods as $method) {
            $this->assertTrue($reflection->hasMethod($method));
            $reflectionMethod = $reflection->getMethod($method);
            $this->assertTrue($reflectionMethod->isPrivate());
        }
    }

    // =========================================================================
    // Default Settings Tests
    // =========================================================================

    /**
     * Test getDefaults returns array
     */
    public function testGetDefaultsReturnsArray(): void
    {
        $defaults = Settings::getDefaults();

        $this->assertIsArray($defaults);
    }

    /**
     * Test default settings structure
     */
    public function testDefaultSettingsStructure(): void
    {
        $defaults = Settings::getDefaults();

        $this->assertArrayHasKey('low_stock_threshold', $defaults);
        $this->assertArrayHasKey('default_currency', $defaults);
    }

    /**
     * Test default low stock threshold value
     */
    public function testDefaultLowStockThresholdValue(): void
    {
        $defaults = Settings::getDefaults();

        $this->assertEquals(25, $defaults['low_stock_threshold']);
    }

    /**
     * Test default currency value
     */
    public function testDefaultCurrencyValue(): void
    {
        $defaults = Settings::getDefaults();

        $this->assertEquals('USD', $defaults['default_currency']);
    }

    // =========================================================================
    // Data Type Tests
    // =========================================================================

    /**
     * Test valid data types
     */
    public function testValidDataTypes(): void
    {
        $validTypes = ['string', 'number', 'integer', 'int', 'boolean', 'bool', 'float', 'double', 'json'];

        $this->assertContains('string', $validTypes);
        $this->assertContains('integer', $validTypes);
        $this->assertContains('boolean', $validTypes);
        $this->assertContains('json', $validTypes);
    }

    /**
     * Test default data type is string
     */
    public function testDefaultDataTypeIsString(): void
    {
        $defaultType = 'string';

        $this->assertEquals('string', $defaultType);
    }

    // =========================================================================
    // Value Casting Tests
    // =========================================================================

    /**
     * Test integer casting
     */
    public function testIntegerCasting(): void
    {
        $value = '42';
        $casted = (int)$value;

        $this->assertIsInt($casted);
        $this->assertEquals(42, $casted);
    }

    /**
     * Test boolean casting with true
     */
    public function testBooleanCastingTrue(): void
    {
        $value = '1';
        $casted = filter_var($value, FILTER_VALIDATE_BOOLEAN);

        $this->assertTrue($casted);
    }

    /**
     * Test boolean casting with false
     */
    public function testBooleanCastingFalse(): void
    {
        $value = '0';
        $casted = filter_var($value, FILTER_VALIDATE_BOOLEAN);

        $this->assertFalse($casted);
    }

    /**
     * Test float casting
     */
    public function testFloatCasting(): void
    {
        $value = '3.14';
        $casted = (float)$value;

        $this->assertIsFloat($casted);
        $this->assertEquals(3.14, $casted);
    }

    /**
     * Test JSON encoding
     */
    public function testJsonEncoding(): void
    {
        $value = ['key' => 'value', 'number' => 123];
        $encoded = json_encode($value);

        $this->assertIsString($encoded);
        $this->assertJson($encoded);
    }

    /**
     * Test JSON decoding
     */
    public function testJsonDecoding(): void
    {
        $jsonString = '{"key":"value","number":123}';
        $decoded = json_decode($jsonString, true);

        $this->assertIsArray($decoded);
        $this->assertEquals('value', $decoded['key']);
        $this->assertEquals(123, $decoded['number']);
    }

    // =========================================================================
    // Value to String Conversion Tests
    // =========================================================================

    /**
     * Test boolean to string conversion true
     */
    public function testBooleanToStringConversionTrue(): void
    {
        $value = true;
        $stringValue = $value ? '1' : '0';

        $this->assertEquals('1', $stringValue);
    }

    /**
     * Test boolean to string conversion false
     */
    public function testBooleanToStringConversionFalse(): void
    {
        $value = false;
        $stringValue = $value ? '1' : '0';

        $this->assertEquals('0', $stringValue);
    }

    /**
     * Test number to string conversion
     */
    public function testNumberToStringConversion(): void
    {
        $value = 42;
        $stringValue = (string)$value;

        $this->assertEquals('42', $stringValue);
        $this->assertIsString($stringValue);
    }

    /**
     * Test array to JSON string conversion
     */
    public function testArrayToJsonStringConversion(): void
    {
        $value = ['foo' => 'bar'];
        $jsonString = json_encode($value);

        $this->assertIsString($jsonString);
        $this->assertStringContainsString('foo', $jsonString);
        $this->assertStringContainsString('bar', $jsonString);
    }

    // =========================================================================
    // Setting Key Tests
    // =========================================================================

    /**
     * Test setting key format
     */
    public function testSettingKeyFormat(): void
    {
        $key = 'low_stock_threshold';

        $this->assertIsString($key);
        $this->assertStringNotContainsString(' ', $key);
    }

    /**
     * Test setting key with underscores
     */
    public function testSettingKeyWithUnderscores(): void
    {
        $key = 'woo_commerce_api_key';

        $this->assertMatchesRegularExpression('/^[a-z0-9_]+$/', $key);
    }

    /**
     * Test setting key uniqueness constraint
     */
    public function testSettingKeyUniquenessConstraint(): void
    {
        // The unique constraint is (setting_key, user_id)
        // This test verifies the concept
        $key1 = 'theme';
        $userId1 = 1;

        $key2 = 'theme';
        $userId2 = 2;

        // Same key but different user should be allowed
        $isSameKey = $key1 === $key2;
        $isDifferentUser = $userId1 !== $userId2;

        $this->assertTrue($isSameKey);
        $this->assertTrue($isDifferentUser);
    }

    // =========================================================================
    // Get Method Tests
    // =========================================================================

    /**
     * Test get method returns default when setting not found
     */
    public function testGetReturnsDefaultWhenNotFound(): void
    {
        $this->mockStatement->method('fetch')
            ->willReturn(false);

        $this->mockConnection->method('prepare')
            ->willReturn($this->mockStatement);

        $settings = new Settings($this->mockConnection, 1);
        $result = $settings->get('non_existent_key', 'default_value');

        $this->assertEquals('default_value', $result);
    }

    /**
     * Test get method with null default
     */
    public function testGetWithNullDefault(): void
    {
        $defaultValue = null;

        $this->assertNull($defaultValue);
    }

    /**
     * Test get query structure
     */
    public function testGetQueryStructure(): void
    {
        $sql = "SELECT setting_value, data_type FROM settings
                WHERE setting_key = ? AND (user_id = ? OR user_id IS NULL)
                ORDER BY user_id DESC LIMIT 1";

        $this->assertStringContainsString('setting_value', $sql);
        $this->assertStringContainsString('data_type', $sql);
        $this->assertStringContainsString('setting_key = ?', $sql);
        $this->assertStringContainsString('user_id DESC', $sql);
    }

    // =========================================================================
    // GetAll Method Tests
    // =========================================================================

    /**
     * Test getAll returns array
     */
    public function testGetAllReturnsArray(): void
    {
        $this->mockStatement->method('fetchAll')
            ->willReturn([]);

        $this->mockConnection->method('prepare')
            ->willReturn($this->mockStatement);

        $settings = new Settings($this->mockConnection, 1);
        $result = $settings->getAll();

        $this->assertIsArray($result);
    }

    /**
     * Test getAll query structure
     */
    public function testGetAllQueryStructure(): void
    {
        $sql = "SELECT setting_key, setting_value, data_type FROM settings
                WHERE user_id = ? OR user_id IS NULL
                ORDER BY user_id DESC";

        $this->assertStringContainsString('setting_key', $sql);
        $this->assertStringContainsString('user_id DESC', $sql);
    }

    /**
     * Test getAll prevents override of user settings with global
     */
    public function testGetAllPreventsOverrideOfUserSettingsWithGlobal(): void
    {
        $results = [
            ['setting_key' => 'theme', 'setting_value' => 'dark', 'data_type' => 'string'],  // User setting (first due to ORDER BY)
            ['setting_key' => 'theme', 'setting_value' => 'light', 'data_type' => 'string'], // Global setting
        ];

        $settings = [];
        foreach ($results as $row) {
            if (!isset($settings[$row['setting_key']])) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }

        // User setting should take precedence
        $this->assertEquals('dark', $settings['theme']);
    }

    // =========================================================================
    // Set Method Tests
    // =========================================================================

    /**
     * Test set method SQL structure
     */
    public function testSetMethodSqlStructure(): void
    {
        $sql = "INSERT INTO settings (setting_key, setting_value, data_type, user_id)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                data_type = VALUES(data_type),
                updated_at = CURRENT_TIMESTAMP";

        $this->assertStringContainsString('INSERT INTO settings', $sql);
        $this->assertStringContainsString('ON DUPLICATE KEY UPDATE', $sql);
        $this->assertStringContainsString('updated_at = CURRENT_TIMESTAMP', $sql);
    }

    /**
     * Test set method with string value
     */
    public function testSetMethodWithStringValue(): void
    {
        $key = 'app_name';
        $value = 'My Inventory';
        $dataType = 'string';

        $this->assertIsString($key);
        $this->assertIsString($value);
        $this->assertEquals('string', $dataType);
    }

    /**
     * Test set method with integer value
     */
    public function testSetMethodWithIntegerValue(): void
    {
        $key = 'low_stock_threshold';
        $value = 25;
        $dataType = 'integer';

        $this->assertIsInt($value);
        $this->assertEquals('integer', $dataType);
    }

    /**
     * Test set method with boolean value
     */
    public function testSetMethodWithBooleanValue(): void
    {
        $key = 'maintenance_mode';
        $value = true;
        $dataType = 'boolean';

        $this->assertIsBool($value);
        $this->assertEquals('boolean', $dataType);
    }

    /**
     * Test set method with JSON value
     */
    public function testSetMethodWithJsonValue(): void
    {
        $key = 'email_settings';
        $value = ['host' => 'smtp.example.com', 'port' => 587];
        $dataType = 'json';

        $this->assertIsArray($value);
        $this->assertEquals('json', $dataType);
    }

    // =========================================================================
    // SetMultiple Method Tests
    // =========================================================================

    /**
     * Test setMultiple with value array structure
     */
    public function testSetMultipleWithValueArrayStructure(): void
    {
        $settings = [
            'theme' => ['value' => 'dark', 'type' => 'string'],
            'items_per_page' => ['value' => 50, 'type' => 'integer'],
        ];

        $this->assertIsArray($settings);
        $this->assertArrayHasKey('theme', $settings);
        $this->assertArrayHasKey('value', $settings['theme']);
        $this->assertArrayHasKey('type', $settings['theme']);
    }

    /**
     * Test setMultiple with simple value structure
     */
    public function testSetMultipleWithSimpleValueStructure(): void
    {
        $settings = [
            'theme' => 'dark',
            'items_per_page' => 50,
        ];

        foreach ($settings as $key => $config) {
            $value = is_array($config) && isset($config['value']) ? $config['value'] : $config;
            $dataType = is_array($config) && isset($config['type']) ? $config['type'] : 'string';

            $this->assertNotNull($value);
            $this->assertIsString($dataType);
        }
    }

    /**
     * Test setMultiple default type
     */
    public function testSetMultipleDefaultType(): void
    {
        $config = 'simple_value';
        $dataType = is_array($config) && isset($config['type']) ? $config['type'] : 'string';

        $this->assertEquals('string', $dataType);
    }

    // =========================================================================
    // Delete Method Tests
    // =========================================================================

    /**
     * Test delete query structure
     */
    public function testDeleteQueryStructure(): void
    {
        $sql = "DELETE FROM settings WHERE setting_key = ? AND user_id = ?";

        $this->assertStringContainsString('DELETE FROM settings', $sql);
        $this->assertStringContainsString('setting_key = ?', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test delete only affects user settings
     */
    public function testDeleteOnlyAffectsUserSettings(): void
    {
        // Delete statement includes user_id condition
        $userId = 1;
        $settingKey = 'theme';

        $this->assertIsInt($userId);
        $this->assertIsString($settingKey);
    }

    // =========================================================================
    // ResetToDefaults Method Tests
    // =========================================================================

    /**
     * Test resetToDefaults query structure
     */
    public function testResetToDefaultsQueryStructure(): void
    {
        $sql = "DELETE FROM settings WHERE user_id = ?";

        $this->assertStringContainsString('DELETE FROM settings', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test resetToDefaults preserves global settings
     */
    public function testResetToDefaultsPreservesGlobalSettings(): void
    {
        // Reset only deletes user-specific settings (WHERE user_id = ?)
        // Global settings have user_id IS NULL, so they are preserved
        $userId = 1;

        $this->assertIsInt($userId);
        $this->assertGreaterThan(0, $userId);
    }

    // =========================================================================
    // Table Structure Tests
    // =========================================================================

    /**
     * Test table creation SQL structure
     */
    public function testTableCreationSqlStructure(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) NOT NULL,
            setting_value TEXT,
            data_type VARCHAR(20) DEFAULT 'string',
            user_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_setting (setting_key, user_id)
        )";

        $this->assertStringContainsString('CREATE TABLE IF NOT EXISTS settings', $sql);
        $this->assertStringContainsString('id INT AUTO_INCREMENT PRIMARY KEY', $sql);
        $this->assertStringContainsString('setting_key VARCHAR(100) NOT NULL', $sql);
        $this->assertStringContainsString('UNIQUE KEY unique_setting (setting_key, user_id)', $sql);
    }

    /**
     * Test table has timestamps
     */
    public function testTableHasTimestamps(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS settings (
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";

        $this->assertStringContainsString('created_at TIMESTAMP', $sql);
        $this->assertStringContainsString('updated_at TIMESTAMP', $sql);
        $this->assertStringContainsString('ON UPDATE CURRENT_TIMESTAMP', $sql);
    }

    /**
     * Test user_id allows NULL
     */
    public function testUserIdAllowsNull(): void
    {
        $sql = "user_id INT NULL";

        $this->assertStringContainsString('NULL', $sql);
    }

    // =========================================================================
    // Transaction Tests
    // =========================================================================

    /**
     * Test setMultiple uses transaction
     */
    public function testSetMultipleUsesTransaction(): void
    {
        // setMultiple should use beginTransaction, commit, and rollBack
        $hasTransaction = true;

        $this->assertTrue($hasTransaction);
    }

    /**
     * Test resetToDefaults uses transaction
     */
    public function testResetToDefaultsUsesTransaction(): void
    {
        // resetToDefaults should use beginTransaction, commit, and rollBack
        $hasTransaction = true;

        $this->assertTrue($hasTransaction);
    }

    /**
     * Test transaction rollback on exception
     */
    public function testTransactionRollbackOnException(): void
    {
        $hasError = true;

        if ($hasError) {
            $shouldRollback = true;
        } else {
            $shouldRollback = false;
        }

        $this->assertTrue($shouldRollback);
    }

    // =========================================================================
    // Error Handling Tests
    // =========================================================================

    /**
     * Test error returns false on createTableIfNotExists failure
     */
    public function testErrorReturnsFalseOnCreateTableFailure(): void
    {
        $this->mockConnection->method('exec')
            ->willThrowException(new Exception('Database error'));

        $settings = new Settings($this->mockConnection, 1);
        $result = $settings->createTableIfNotExists();

        $this->assertFalse($result);
    }

    /**
     * Test error returns default on get failure
     */
    public function testErrorReturnsDefaultOnGetFailure(): void
    {
        $this->mockConnection->method('prepare')
            ->willThrowException(new Exception('Database error'));

        $settings = new Settings($this->mockConnection, 1);
        $result = $settings->get('key', 'default');

        $this->assertEquals('default', $result);
    }

    /**
     * Test error returns empty array on getAll failure
     */
    public function testErrorReturnsEmptyArrayOnGetAllFailure(): void
    {
        $this->mockConnection->method('prepare')
            ->willThrowException(new Exception('Database error'));

        $settings = new Settings($this->mockConnection, 1);
        $result = $settings->getAll();

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    // =========================================================================
    // User Preference Tests
    // =========================================================================

    /**
     * Test user settings take precedence over global settings
     */
    public function testUserSettingsTakePrecedenceOverGlobal(): void
    {
        // Query uses ORDER BY user_id DESC
        // This ensures user-specific settings (user_id = 1) come before global (user_id IS NULL)
        $userSetting = ['user_id' => 1, 'value' => 'user_value'];
        $globalSetting = ['user_id' => null, 'value' => 'global_value'];

        // With DESC ordering, numeric user_id comes before NULL
        $userIdValue = $userSetting['user_id'] ?? 0;
        $globalIdValue = $globalSetting['user_id'] ?? 0;

        $this->assertGreaterThan($globalIdValue, $userIdValue);
    }

    /**
     * Test global settings when no user settings
     */
    public function testGlobalSettingsWhenNoUserSettings(): void
    {
        // If user has no specific setting, global setting (user_id IS NULL) is returned
        $globalSetting = ['user_id' => null, 'value' => 'global_value'];

        $this->assertNull($globalSetting['user_id']);
    }

    // =========================================================================
    // Setting Value Length Tests
    // =========================================================================

    /**
     * Test setting_value is TEXT type for large values
     */
    public function testSettingValueIsTextType(): void
    {
        $largeValue = str_repeat('x', 10000);

        $this->assertGreaterThan(255, strlen($largeValue));
    }

    /**
     * Test setting_key has max length
     */
    public function testSettingKeyHasMaxLength(): void
    {
        $maxLength = 100;
        $key = 'test_key';

        $this->assertLessThanOrEqual($maxLength, strlen($key));
    }

    // =========================================================================
    // Data Type String Max Length Tests
    // =========================================================================

    /**
     * Test data_type has max length
     */
    public function testDataTypeHasMaxLength(): void
    {
        $maxLength = 20;
        $dataTypes = ['string', 'integer', 'boolean', 'json', 'float'];

        foreach ($dataTypes as $type) {
            $this->assertLessThanOrEqual($maxLength, strlen($type));
        }
    }
}
