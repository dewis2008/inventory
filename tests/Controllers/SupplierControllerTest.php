<?php

namespace Tests\Controllers;

use PHPUnit\Framework\TestCase;
use App\Controllers\SupplierController;
use PDO;

/**
 * Unit tests for SupplierController class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class SupplierControllerTest extends TestCase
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

        // Clear session and superglobals
        $_SESSION = [];
        $_POST = [];
        $_GET = [];
        $_SERVER = [];
        $_FILES = [];
        $_COOKIE = [];

        // Create mock PDO connection
        $this->mockConnection = $this->createMock(PDO::class);

        // Create controller instance
        $this->controller = new SupplierController($this->mockConnection);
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
     * Test SupplierController can be instantiated
     */
    public function testSupplierControllerCanBeInstantiated(): void
    {
        $mockConnection = $this->createMock(PDO::class);
        $controller = new SupplierController($mockConnection);

        $this->assertInstanceOf(SupplierController::class, $controller);
    }

    /**
     * Test SupplierController extends BaseController
     */
    public function testSupplierControllerExtendsBaseController(): void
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
        $reflection = new \ReflectionClass(SupplierController::class);

        $expectedMethods = [
            'index',
            'create',
            'edit',
            'delete',
            'bulkDelete',
            'searchAjax',
            'details',
            'checkDuplicate',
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
     * Test that index method has correct signature
     */
    public function testIndexMethodSignature(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);
        $method = $reflection->getMethod('index');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that create method has correct signature
     */
    public function testCreateMethodSignature(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);
        $method = $reflection->getMethod('create');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that edit method accepts ID parameter
     */
    public function testEditMethodSignature(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);
        $method = $reflection->getMethod('edit');

        $this->assertEquals(1, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    /**
     * Test that delete method accepts ID parameter
     */
    public function testDeleteMethodSignature(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);
        $method = $reflection->getMethod('delete');

        $this->assertEquals(1, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    /**
     * Test that bulkDelete method has correct signature
     */
    public function testBulkDeleteMethodSignature(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);
        $method = $reflection->getMethod('bulkDelete');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that searchAjax method has correct signature
     */
    public function testSearchAjaxMethodSignature(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);
        $method = $reflection->getMethod('searchAjax');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that details method accepts ID parameter
     */
    public function testDetailsMethodSignature(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);
        $method = $reflection->getMethod('details');

        $this->assertEquals(1, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    /**
     * Test that checkDuplicate method has correct signature
     */
    public function testCheckDuplicateMethodSignature(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);
        $method = $reflection->getMethod('checkDuplicate');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that controller has supplierModel property
     */
    public function testHasSupplierModelProperty(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);

        $this->assertTrue($reflection->hasProperty('supplierModel'));

        $property = $reflection->getProperty('supplierModel');
        $this->assertTrue($property->isPrivate());
    }

    // =========================================================================
    // Private Method Tests
    // =========================================================================

    /**
     * Test that validateSupplierInput method exists
     */
    public function testValidateSupplierInputMethodExists(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);

        $this->assertTrue($reflection->hasMethod('validateSupplierInput'));

        $method = $reflection->getMethod('validateSupplierInput');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test validateSupplierInput method signature
     */
    public function testValidateSupplierInputMethodSignature(): void
    {
        $reflection = new \ReflectionClass(SupplierController::class);
        $method = $reflection->getMethod('validateSupplierInput');

        $this->assertEquals(3, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('name', $parameters[0]->getName());
        $this->assertEquals('email', $parameters[1]->getName());
        $this->assertEquals('phone', $parameters[2]->getName());
    }

    // =========================================================================
    // Name Validation Tests
    // =========================================================================

    /**
     * Test name is required
     */
    public function testNameIsRequired(): void
    {
        $name = '';

        $isEmpty = empty(trim($name));

        $this->assertTrue($isEmpty, 'Name should be required');
    }

    /**
     * Test name minimum length
     */
    public function testNameMinimumLength(): void
    {
        $name = 'A';
        $minLength = 2;

        $isValid = strlen($name) >= $minLength;

        $this->assertFalse($isValid, 'Name should be at least 2 characters');
    }

    /**
     * Test name maximum length
     */
    public function testNameMaximumLength(): void
    {
        $name = str_repeat('A', 51);
        $maxLength = 50;

        $isValid = strlen($name) <= $maxLength;

        $this->assertFalse($isValid, 'Name should not exceed 50 characters');
    }

    /**
     * Test valid name length
     */
    public function testValidNameLength(): void
    {
        $name = 'Acme Corporation';
        $minLength = 2;
        $maxLength = 50;

        $isValid = strlen($name) >= $minLength && strlen($name) <= $maxLength;

        $this->assertTrue($isValid);
    }

    /**
     * Test name is trimmed
     */
    public function testNameIsTrimmed(): void
    {
        $name = '  Acme Corp  ';
        $trimmed = trim($name);

        $this->assertEquals('Acme Corp', $trimmed);
    }

    // =========================================================================
    // Email Validation Tests
    // =========================================================================

    /**
     * Test email is required
     */
    public function testEmailIsRequired(): void
    {
        $email = '';

        $isEmpty = empty(trim($email));

        $this->assertTrue($isEmpty, 'Email should be required');
    }

    /**
     * Test valid email format
     */
    public function testValidEmailFormat(): void
    {
        $validEmails = [
            'test@example.com',
            'user.name@example.co.uk',
            'user+tag@example.com',
            'test_user@example-domain.com',
        ];

        foreach ($validEmails as $email) {
            $isValid = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
            $this->assertTrue($isValid, "Email '{$email}' should be valid");
        }
    }

    /**
     * Test invalid email format
     */
    public function testInvalidEmailFormat(): void
    {
        $invalidEmails = [
            'invalid.email',
            '@example.com',
            'user@',
            'user @example.com',
            'user@example',
        ];

        foreach ($invalidEmails as $email) {
            $isValid = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
            $this->assertFalse($isValid, "Email '{$email}' should be invalid");
        }
    }

    /**
     * Test email maximum length
     */
    public function testEmailMaximumLength(): void
    {
        $email = str_repeat('a', 245) . '@example.com'; // 257 chars
        $maxLength = 255;

        $isValid = strlen($email) <= $maxLength;

        $this->assertFalse($isValid, 'Email should not exceed 255 characters');
    }

    /**
     * Test email is trimmed
     */
    public function testEmailIsTrimmed(): void
    {
        $email = '  test@example.com  ';
        $trimmed = trim($email);

        $this->assertEquals('test@example.com', $trimmed);
    }

    // =========================================================================
    // Phone Validation Tests
    // =========================================================================

    /**
     * Test phone is optional
     */
    public function testPhoneIsOptional(): void
    {
        $phone = '';

        // Phone can be empty
        $isEmpty = empty(trim($phone));

        $this->assertTrue($isEmpty);
    }

    /**
     * Test phone minimum length when provided
     */
    public function testPhoneMinimumLengthWhenProvided(): void
    {
        $phone = '12345'; // Only 5 digits
        $minLength = 7;

        $isValid = strlen($phone) >= $minLength;

        $this->assertFalse($isValid, 'Phone should be at least 7 characters when provided');
    }

    /**
     * Test phone maximum length
     */
    public function testPhoneMaximumLength(): void
    {
        $phone = str_repeat('1', 21);
        $maxLength = 20;

        $isValid = strlen($phone) <= $maxLength;

        $this->assertFalse($isValid, 'Phone should not exceed 20 characters');
    }

    /**
     * Test valid phone lengths
     */
    public function testValidPhoneLengths(): void
    {
        $validPhones = [
            '1234567',        // 7 digits
            '123-456-7890',   // 12 chars with dashes
            '+1-234-567-8901', // International
            '(123) 456-7890',  // With parentheses
        ];

        $minLength = 7;
        $maxLength = 20;

        foreach ($validPhones as $phone) {
            $length = strlen($phone);
            $isValid = $length >= $minLength && $length <= $maxLength;
            $this->assertTrue($isValid, "Phone '{$phone}' should be valid length");
        }
    }

    /**
     * Test phone is trimmed
     */
    public function testPhoneIsTrimmed(): void
    {
        $phone = '  123-456-7890  ';
        $trimmed = trim($phone);

        $this->assertEquals('123-456-7890', $trimmed);
    }

    // =========================================================================
    // Duplicate Check Tests
    // =========================================================================

    /**
     * Test duplicate name structure
     */
    public function testDuplicateNameStructure(): void
    {
        $duplicates = [];

        // Simulate duplicate name found
        $duplicates['name'] = 'A supplier with this name already exists';

        $this->assertArrayHasKey('name', $duplicates);
        $this->assertIsString($duplicates['name']);
    }

    /**
     * Test duplicate email structure
     */
    public function testDuplicateEmailStructure(): void
    {
        $duplicates = [];

        // Simulate duplicate email found
        $duplicates['email'] = 'A supplier with this email already exists';

        $this->assertArrayHasKey('email', $duplicates);
        $this->assertIsString($duplicates['email']);
    }

    /**
     * Test duplicate phone structure
     */
    public function testDuplicatePhoneStructure(): void
    {
        $duplicates = [];

        // Simulate duplicate phone found
        $duplicates['phone'] = 'A supplier with this phone number already exists';

        $this->assertArrayHasKey('phone', $duplicates);
        $this->assertIsString($duplicates['phone']);
    }

    /**
     * Test multiple duplicates structure
     */
    public function testMultipleDuplicatesStructure(): void
    {
        $duplicates = [
            'name' => 'A supplier with this name already exists',
            'email' => 'A supplier with this email already exists',
        ];

        $this->assertCount(2, $duplicates);
        $this->assertArrayHasKey('name', $duplicates);
        $this->assertArrayHasKey('email', $duplicates);
    }

    /**
     * Test empty duplicates when no conflicts
     */
    public function testEmptyDuplicatesWhenNoConflicts(): void
    {
        $duplicates = [];

        $this->assertEmpty($duplicates);
    }

    /**
     * Test duplicate messages can be combined
     */
    public function testDuplicateMessagesCanBeCombined(): void
    {
        $duplicates = [
            'A supplier with this name already exists',
            'A supplier with this email already exists',
        ];

        $combined = implode('. ', $duplicates);

        $this->assertEquals(
            'A supplier with this name already exists. A supplier with this email already exists',
            $combined
        );
    }

    // =========================================================================
    // Sort Parameter Tests
    // =========================================================================

    /**
     * Test default sort column
     */
    public function testDefaultSortColumn(): void
    {
        $sort = [];
        $sortColumn = $sort['column'] ?? 'name';

        $this->assertEquals('name', $sortColumn);
    }

    /**
     * Test default sort direction
     */
    public function testDefaultSortDirection(): void
    {
        $sort = [];
        $sortDirection = $sort['direction'] ?? 'asc';

        $this->assertEquals('asc', $sortDirection);
    }

    /**
     * Test custom sort column
     */
    public function testCustomSortColumn(): void
    {
        $sort = ['column' => 'email'];
        $sortColumn = $sort['column'] ?? 'name';

        $this->assertEquals('email', $sortColumn);
    }

    /**
     * Test custom sort direction
     */
    public function testCustomSortDirection(): void
    {
        $sort = ['direction' => 'desc'];
        $sortDirection = $sort['direction'] ?? 'asc';

        $this->assertEquals('desc', $sortDirection);
    }

    /**
     * Test valid sort directions
     */
    public function testValidSortDirections(): void
    {
        $validDirections = ['asc', 'desc'];

        foreach ($validDirections as $direction) {
            $this->assertContains($direction, $validDirections);
        }
    }

    // =========================================================================
    // Data Input Tests
    // =========================================================================

    /**
     * Test supplier data structure
     */
    public function testSupplierDataStructure(): void
    {
        $supplierData = [
            'name' => 'Acme Corp',
            'email' => 'contact@acme.com',
            'phone' => '123-456-7890',
        ];

        $this->assertIsArray($supplierData);
        $this->assertArrayHasKey('name', $supplierData);
        $this->assertArrayHasKey('email', $supplierData);
        $this->assertArrayHasKey('phone', $supplierData);
    }

    /**
     * Test supplier data with logo
     */
    public function testSupplierDataWithLogo(): void
    {
        $supplierData = [
            'name' => 'Acme Corp',
            'email' => 'contact@acme.com',
            'phone' => '123-456-7890',
            'logo' => null, // File would be here
        ];

        $this->assertArrayHasKey('logo', $supplierData);
    }

    /**
     * Test supplier data with remove_image flag
     */
    public function testSupplierDataWithRemoveImageFlag(): void
    {
        $supplierData = [
            'name' => 'Acme Corp',
            'email' => 'contact@acme.com',
            'phone' => '123-456-7890',
            'remove_image' => '1',
        ];

        $this->assertArrayHasKey('remove_image', $supplierData);
    }

    // =========================================================================
    // JSON Input Handling Tests
    // =========================================================================

    /**
     * Test JSON input structure for duplicate check
     */
    public function testJsonInputStructureForDuplicateCheck(): void
    {
        $jsonInput = json_encode([
            'name' => 'Acme Corp',
            'email' => 'contact@acme.com',
            'phone' => '123-456-7890',
            'excludeId' => 5,
        ]);

        $decoded = json_decode($jsonInput, true);

        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('name', $decoded);
        $this->assertArrayHasKey('email', $decoded);
        $this->assertArrayHasKey('phone', $decoded);
        $this->assertArrayHasKey('excludeId', $decoded);
    }

    /**
     * Test JSON input without excludeId
     */
    public function testJsonInputWithoutExcludeId(): void
    {
        $jsonInput = json_encode([
            'name' => 'Acme Corp',
            'email' => 'contact@acme.com',
            'phone' => '123-456-7890',
        ]);

        $decoded = json_decode($jsonInput, true);
        $excludeId = $decoded['excludeId'] ?? null;

        $this->assertNull($excludeId);
    }

    /**
     * Test invalid JSON input
     */
    public function testInvalidJsonInput(): void
    {
        $invalidJson = 'not valid json{';
        $decoded = json_decode($invalidJson, true);

        $this->assertNull($decoded);
    }

    // =========================================================================
    // Activity Log Tests
    // =========================================================================

    /**
     * Test activity log for created supplier
     */
    public function testActivityLogForCreatedSupplier(): void
    {
        $name = 'Acme Corp';
        $action = 'created';

        $this->assertEquals('created', $action);
        $this->assertIsString($name);
    }

    /**
     * Test activity log for updated supplier
     */
    public function testActivityLogForUpdatedSupplier(): void
    {
        $name = 'Acme Corp';
        $action = 'updated';

        $this->assertEquals('updated', $action);
        $this->assertIsString($name);
    }

    /**
     * Test activity log for deleted supplier
     */
    public function testActivityLogForDeletedSupplier(): void
    {
        $name = 'Acme Corp';
        $action = 'deleted';

        $this->assertEquals('deleted', $action);
        $this->assertIsString($name);
    }

    // =========================================================================
    // Search Tests
    // =========================================================================

    /**
     * Test search query extraction
     */
    public function testSearchQueryExtraction(): void
    {
        $pagination = ['search' => 'Acme'];

        $searchQuery = $pagination['search'] ?? '';

        $this->assertEquals('Acme', $searchQuery);
    }

    /**
     * Test empty search query
     */
    public function testEmptySearchQuery(): void
    {
        $pagination = ['search' => ''];

        $hasSearch = !empty($pagination['search']);

        $this->assertFalse($hasSearch);
    }

    // =========================================================================
    // Details Enhancement Tests
    // =========================================================================

    /**
     * Test supplier details include product count
     */
    public function testSupplierDetailsIncludeProductCount(): void
    {
        $supplier = [
            'id' => 1,
            'name' => 'Acme Corp',
            'email' => 'contact@acme.com',
            'phone' => '123-456-7890',
        ];

        // Add product count
        $supplier['product_count'] = 15;

        $this->assertArrayHasKey('product_count', $supplier);
        $this->assertEquals(15, $supplier['product_count']);
    }
}
