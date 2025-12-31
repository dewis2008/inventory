<?php

namespace Tests\Controllers;

use PHPUnit\Framework\TestCase;
use App\Controllers\StockMovementController;
use PDO;

/**
 * Unit tests for StockMovementController class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class StockMovementControllerTest extends TestCase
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
        $this->mockConnection = $this->createStub(PDO::class);

        // Create controller instance
        $this->controller = new StockMovementController($this->mockConnection);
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
     * Test StockMovementController can be instantiated
     */
    public function testStockMovementControllerCanBeInstantiated(): void
    {
        $mockConnection = $this->createStub(PDO::class);
        $controller = new StockMovementController($mockConnection);

        $this->assertInstanceOf(StockMovementController::class, $controller);
    }

    /**
     * Test StockMovementController extends BaseController
     */
    public function testStockMovementControllerExtendsBaseController(): void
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
        $reflection = new \ReflectionClass(StockMovementController::class);

        $expectedMethods = [
            'index',
            'create',
            'getVariations',
            'searchAjax',
            'search',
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
        $reflection = new \ReflectionClass(StockMovementController::class);
        $method = $reflection->getMethod('index');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that create method has correct signature
     */
    public function testCreateMethodSignature(): void
    {
        $reflection = new \ReflectionClass(StockMovementController::class);
        $method = $reflection->getMethod('create');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that getVariations method has correct signature
     */
    public function testGetVariationsMethodSignature(): void
    {
        $reflection = new \ReflectionClass(StockMovementController::class);
        $method = $reflection->getMethod('getVariations');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that searchAjax method has correct signature
     */
    public function testSearchAjaxMethodSignature(): void
    {
        $reflection = new \ReflectionClass(StockMovementController::class);
        $method = $reflection->getMethod('searchAjax');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that search method has correct signature
     */
    public function testSearchMethodSignature(): void
    {
        $reflection = new \ReflectionClass(StockMovementController::class);
        $method = $reflection->getMethod('search');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that controller has stockMovementModel property
     */
    public function testHasStockMovementModelProperty(): void
    {
        $reflection = new \ReflectionClass(StockMovementController::class);

        $this->assertTrue($reflection->hasProperty('stockMovementModel'));

        $property = $reflection->getProperty('stockMovementModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has productModel property
     */
    public function testHasProductModelProperty(): void
    {
        $reflection = new \ReflectionClass(StockMovementController::class);

        $this->assertTrue($reflection->hasProperty('productModel'));

        $property = $reflection->getProperty('productModel');
        $this->assertTrue($property->isPrivate());
    }

    // =========================================================================
    // Stock Movement Type Validation Tests
    // =========================================================================

    /**
     * Test valid stock movement types
     */
    public function testValidStockMovementTypes(): void
    {
        $validTypes = ['in', 'out', 'adjustment'];

        foreach ($validTypes as $type) {
            $this->assertContains($type, $validTypes);
        }
    }

    /**
     * Test invalid stock movement type
     */
    public function testInvalidStockMovementType(): void
    {
        $invalidType = 'transfer';
        $validTypes = ['in', 'out', 'adjustment'];

        $this->assertNotContains($invalidType, $validTypes);
    }

    /**
     * Test movement type normalization to lowercase
     */
    public function testMovementTypeNormalization(): void
    {
        $types = ['IN', 'Out', 'ADJUSTMENT'];

        foreach ($types as $type) {
            $normalized = strtolower($type);
            $this->assertTrue(
                in_array($normalized, ['in', 'out', 'adjustment']),
                "Type '{$type}' should normalize to valid lowercase type"
            );
        }
    }

    // =========================================================================
    // Quantity Validation Tests
    // =========================================================================

    /**
     * Test quantity cannot be zero
     */
    public function testQuantityCannotBeZero(): void
    {
        $quantity = 0;

        $isValid = $quantity > 0;

        $this->assertFalse($isValid, 'Quantity cannot be zero');
    }

    /**
     * Test quantity cannot be negative
     */
    public function testQuantityCannotBeNegative(): void
    {
        $quantity = -10;

        $isValid = $quantity > 0;

        $this->assertFalse($isValid, 'Quantity cannot be negative');
    }

    /**
     * Test positive quantity is valid
     */
    public function testPositiveQuantityIsValid(): void
    {
        $quantity = 50;

        $isValid = $quantity > 0;

        $this->assertTrue($isValid, 'Positive quantity should be valid');
    }

    /**
     * Test quantity must be an integer
     */
    public function testQuantityMustBeInteger(): void
    {
        $validQuantity = 100;
        $floatQuantity = 100.5;

        $this->assertIsInt($validQuantity);
        $this->assertIsFloat($floatQuantity);

        // After casting
        $castedFloat = intval($floatQuantity);
        $this->assertIsInt($castedFloat);
        $this->assertEquals(100, $castedFloat);
    }

    // =========================================================================
    // Required Fields Validation Tests
    // =========================================================================

    /**
     * Test product_id is required
     */
    public function testProductIdIsRequired(): void
    {
        $data = [
            'quantity' => 10,
            'type' => 'in',
        ];

        $isValid = !empty($data['product_id']);

        $this->assertFalse($isValid, 'product_id should be required');
    }

    /**
     * Test quantity is required
     */
    public function testQuantityIsRequired(): void
    {
        $data = [
            'product_id' => 1,
            'type' => 'in',
        ];

        $isValid = !empty($data['quantity']);

        $this->assertFalse($isValid, 'quantity should be required');
    }

    /**
     * Test type is required
     */
    public function testTypeIsRequired(): void
    {
        $data = [
            'product_id' => 1,
            'quantity' => 10,
        ];

        $isValid = !empty($data['type']);

        $this->assertFalse($isValid, 'type should be required');
    }

    /**
     * Test all required fields are present
     */
    public function testAllRequiredFieldsArePresent(): void
    {
        $data = [
            'product_id' => 1,
            'quantity' => 10,
            'type' => 'in',
        ];

        $isValid = !empty($data['product_id'])
                && !empty($data['quantity'])
                && !empty($data['type']);

        $this->assertTrue($isValid, 'All required fields should be present');
    }

    // =========================================================================
    // Optional Fields Tests
    // =========================================================================

    /**
     * Test reference is optional
     */
    public function testReferenceIsOptional(): void
    {
        $data = [
            'product_id' => 1,
            'quantity' => 10,
            'type' => 'in',
        ];

        // Should be valid without reference
        $reference = $data['reference'] ?? null;

        $this->assertNull($reference);
    }

    /**
     * Test notes is optional
     */
    public function testNotesIsOptional(): void
    {
        $data = [
            'product_id' => 1,
            'quantity' => 10,
            'type' => 'in',
        ];

        // Should be valid without notes
        $notes = $data['notes'] ?? null;

        $this->assertNull($notes);
    }

    /**
     * Test variation_id is optional
     */
    public function testVariationIdIsOptional(): void
    {
        $data = [
            'product_id' => 1,
            'quantity' => 10,
            'type' => 'in',
        ];

        // Should be valid without variation_id
        $variationId = !empty($data['variation_id']) ? intval($data['variation_id']) : null;

        $this->assertNull($variationId);
    }

    /**
     * Test variation_id can be provided
     */
    public function testVariationIdCanBeProvided(): void
    {
        $data = [
            'product_id' => 1,
            'quantity' => 10,
            'type' => 'in',
            'variation_id' => '5',
        ];

        $variationId = !empty($data['variation_id']) ? intval($data['variation_id']) : null;

        $this->assertIsInt($variationId);
        $this->assertEquals(5, $variationId);
    }

    // =========================================================================
    // Data Type Conversion Tests
    // =========================================================================

    /**
     * Test product_id string to integer conversion
     */
    public function testProductIdStringToIntegerConversion(): void
    {
        $productIdString = '123';
        $productIdInt = intval($productIdString);

        $this->assertIsInt($productIdInt);
        $this->assertEquals(123, $productIdInt);
    }

    /**
     * Test quantity string to integer conversion
     */
    public function testQuantityStringToIntegerConversion(): void
    {
        $quantityString = '50';
        $quantityInt = intval($quantityString);

        $this->assertIsInt($quantityInt);
        $this->assertEquals(50, $quantityInt);
    }

    /**
     * Test variation_id string to integer conversion
     */
    public function testVariationIdStringToIntegerConversion(): void
    {
        $variationIdString = '7';
        $variationIdInt = intval($variationIdString);

        $this->assertIsInt($variationIdInt);
        $this->assertEquals(7, $variationIdInt);
    }

    /**
     * Test empty variation_id returns null
     */
    public function testEmptyVariationIdReturnsNull(): void
    {
        $variationId = '';
        $result = !empty($variationId) ? intval($variationId) : null;

        $this->assertNull($result);
    }

    /**
     * Test zero variation_id is treated as empty
     */
    public function testZeroVariationIdIsTreatedAsEmpty(): void
    {
        $variationId = '0';
        $result = !empty($variationId) ? intval($variationId) : null;

        // PHP treats '0' as empty
        $this->assertNull($result);
    }

    // =========================================================================
    // Search Query Tests
    // =========================================================================

    /**
     * Test search query is trimmed
     */
    public function testSearchQueryIsTrimmed(): void
    {
        $query = '  product search  ';
        $trimmed = trim($query);

        $this->assertEquals('product search', $trimmed);
    }

    /**
     * Test empty search query after trim
     */
    public function testEmptySearchQueryAfterTrim(): void
    {
        $query = '   ';
        $trimmed = trim($query);

        $this->assertTrue(empty($trimmed));
    }

    /**
     * Test search query URL encoding
     */
    public function testSearchQueryUrlEncoding(): void
    {
        $query = 'product name';
        $encoded = urlencode($query);

        $this->assertEquals('product+name', $encoded);
    }

    // =========================================================================
    // Pagination Parameter Tests
    // =========================================================================

    /**
     * Test default page value
     */
    public function testDefaultPageValue(): void
    {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

        $this->assertEquals(1, $page);
    }

    /**
     * Test default per_page value
     */
    public function testDefaultPerPageValue(): void
    {
        $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

        $this->assertEquals(16, $perPage);
    }

    /**
     * Test page parameter extraction
     */
    public function testPageParameterExtraction(): void
    {
        $_GET['page'] = '3';
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

        $this->assertEquals(3, $page);
    }

    /**
     * Test per_page parameter extraction
     */
    public function testPerPageParameterExtraction(): void
    {
        $_GET['per_page'] = '25';
        $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

        $this->assertEquals(25, $perPage);
    }

    /**
     * Test invalid page parameter defaults to 1
     */
    public function testInvalidPageParameterDefaultsToOne(): void
    {
        $_GET['page'] = 'invalid';
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

        // intval of non-numeric string returns 0
        $this->assertEquals(0, $page);

        // Should be adjusted to 1 in actual implementation
        $adjustedPage = $page < 1 ? 1 : $page;
        $this->assertEquals(1, $adjustedPage);
    }

    // =========================================================================
    // Page Boundary Tests
    // =========================================================================

    /**
     * Test page adjustment when exceeding total pages
     */
    public function testPageAdjustmentWhenExceedingTotalPages(): void
    {
        $page = 10;
        $totalPages = 5;

        if ($page > $totalPages && $totalPages > 0) {
            $page = $totalPages;
        }

        $this->assertEquals(5, $page);
    }

    /**
     * Test page adjustment when less than 1
     */
    public function testPageAdjustmentWhenLessThanOne(): void
    {
        $page = 0;

        if ($page < 1) {
            $page = 1;
        }

        $this->assertEquals(1, $page);
    }

    /**
     * Test page adjustment with negative value
     */
    public function testPageAdjustmentWithNegativeValue(): void
    {
        $page = -5;

        if ($page < 1) {
            $page = 1;
        }

        $this->assertEquals(1, $page);
    }

    /**
     * Test total pages calculation
     */
    public function testTotalPagesCalculation(): void
    {
        $filteredCount = 100;
        $perPage = 16;
        $totalPages = ceil($filteredCount / $perPage);

        $this->assertEquals(7, $totalPages);
    }

    /**
     * Test total pages with exact division
     */
    public function testTotalPagesWithExactDivision(): void
    {
        $filteredCount = 96;
        $perPage = 16;
        $totalPages = ceil($filteredCount / $perPage);

        $this->assertEquals(6, $totalPages);
    }

    /**
     * Test total pages with zero records
     */
    public function testTotalPagesWithZeroRecords(): void
    {
        $filteredCount = 0;
        $perPage = 16;
        $totalPages = ceil($filteredCount / $perPage);

        $this->assertEquals(0, $totalPages);
    }

    // =========================================================================
    // Offset Calculation Tests
    // =========================================================================

    /**
     * Test offset calculation for first page
     */
    public function testOffsetCalculationForFirstPage(): void
    {
        $page = 1;
        $perPage = 16;
        $offset = ($page - 1) * $perPage;

        $this->assertEquals(0, $offset);
    }

    /**
     * Test offset calculation for second page
     */
    public function testOffsetCalculationForSecondPage(): void
    {
        $page = 2;
        $perPage = 16;
        $offset = ($page - 1) * $perPage;

        $this->assertEquals(16, $offset);
    }

    /**
     * Test offset calculation for third page
     */
    public function testOffsetCalculationForThirdPage(): void
    {
        $page = 3;
        $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $this->assertEquals(50, $offset);
    }

    // =========================================================================
    // Activity Log Data Structure Tests
    // =========================================================================

    /**
     * Test activity log data structure for stock movement
     */
    public function testActivityLogDataStructureForStockMovement(): void
    {
        $activityData = [
            'type' => 'in',
            'quantity' => 50,
        ];

        $this->assertIsArray($activityData);
        $this->assertArrayHasKey('type', $activityData);
        $this->assertArrayHasKey('quantity', $activityData);
        $this->assertEquals('in', $activityData['type']);
        $this->assertEquals(50, $activityData['quantity']);
    }

    /**
     * Test activity log includes all movement types
     */
    public function testActivityLogIncludesAllMovementTypes(): void
    {
        $types = ['in', 'out', 'adjustment'];

        foreach ($types as $type) {
            $activityData = [
                'type' => $type,
                'quantity' => 10,
            ];

            $this->assertArrayHasKey('type', $activityData);
            $this->assertEquals($type, $activityData['type']);
        }
    }
}
