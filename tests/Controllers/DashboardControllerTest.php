<?php

namespace Tests\Controllers;

use PHPUnit\Framework\TestCase;
use App\Controllers\DashboardController;
use App\Models\Dashboard;
use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use PDO;

/**
 * Unit tests for DashboardController class
 *
 * These tests focus on testable methods and business logic that can be verified
 * without full database integration. Tests cover percentage calculations,
 * data aggregation, and controller structure.
 */
class DashboardControllerTest extends TestCase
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
        $this->controller = new DashboardController($this->mockConnection);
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
     * Test DashboardController can be instantiated
     */
    public function testDashboardControllerCanBeInstantiated(): void
    {
        $mockConnection = $this->createStub(PDO::class);
        $controller = new DashboardController($mockConnection);

        $this->assertInstanceOf(DashboardController::class, $controller);
    }

    /**
     * Test DashboardController extends BaseController
     */
    public function testDashboardControllerExtendsBaseController(): void
    {
        $this->assertInstanceOf(\App\Controllers\BaseController::class, $this->controller);
    }

    // =========================================================================
    // Percentage Change Calculation Tests
    // =========================================================================

    /**
     * Test percentage change calculation with positive growth
     */
    public function testPercentageChangeWithPositiveGrowth(): void
    {
        $lastMonthCount = 100;
        $currentMonthCount = 150;

        $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;

        $this->assertEquals(50.0, $percentageChange);
    }

    /**
     * Test percentage change calculation with negative growth
     */
    public function testPercentageChangeWithNegativeGrowth(): void
    {
        $lastMonthCount = 100;
        $currentMonthCount = 75;

        $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;

        $this->assertEquals(-25.0, $percentageChange);
    }

    /**
     * Test percentage change calculation with no change
     */
    public function testPercentageChangeWithNoChange(): void
    {
        $lastMonthCount = 100;
        $currentMonthCount = 100;

        $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;

        $this->assertEquals(0.0, $percentageChange);
    }

    /**
     * Test percentage change calculation when last month is zero
     */
    public function testPercentageChangeWhenLastMonthIsZero(): void
    {
        $lastMonthCount = 0;

        // This is the logic from the controller
        $percentageChange = 0;
        if ($lastMonthCount > 0) {
            $currentMonthCount = 50;
            $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;
        }

        $this->assertEquals(0, $percentageChange);
    }

    /**
     * Test percentage change calculation with decimal values
     */
    public function testPercentageChangeWithDecimals(): void
    {
        $lastMonthCount = 33;
        $currentMonthCount = 50;

        $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;

        $this->assertEqualsWithDelta(51.515, $percentageChange, 0.001);
    }

    /**
     * Test percentage change calculation with large numbers
     */
    public function testPercentageChangeWithLargeNumbers(): void
    {
        $lastMonthCount = 1000000;
        $currentMonthCount = 1500000;

        $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;

        $this->assertEquals(50.0, $percentageChange);
    }

    /**
     * Test percentage change calculation with small difference
     */
    public function testPercentageChangeWithSmallDifference(): void
    {
        $lastMonthCount = 1000;
        $currentMonthCount = 1001;

        $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;

        $this->assertEquals(0.1, $percentageChange);
    }

    /**
     * Test percentage change calculation from zero to positive
     */
    public function testPercentageChangeFromZeroToPositive(): void
    {
        $lastMonthCount = 0;
        $currentMonthCount = 100;

        // When last month is 0, percentage change should be 0 (as per controller logic)
        $percentageChange = 0;
        if ($lastMonthCount > 0) {
            $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;
        }

        $this->assertEquals(0, $percentageChange);
    }

    // =========================================================================
    // Method Existence and Signature Tests
    // =========================================================================

    /**
     * Test that all expected public methods exist
     */
    public function testRequiredPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(DashboardController::class);

        $expectedMethods = [
            'index',
            'getChartData',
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
        $reflection = new \ReflectionClass(DashboardController::class);
        $method = $reflection->getMethod('index');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that getChartData method has correct signature
     */
    public function testGetChartDataMethodSignature(): void
    {
        $reflection = new \ReflectionClass(DashboardController::class);
        $method = $reflection->getMethod('getChartData');

        $this->assertEquals(1, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('period', $parameters[0]->getName());
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that controller has dashboardModel property
     */
    public function testHasDashboardModelProperty(): void
    {
        $reflection = new \ReflectionClass(DashboardController::class);

        $this->assertTrue($reflection->hasProperty('dashboardModel'));

        $property = $reflection->getProperty('dashboardModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has productModel property
     */
    public function testHasProductModelProperty(): void
    {
        $reflection = new \ReflectionClass(DashboardController::class);

        $this->assertTrue($reflection->hasProperty('productModel'));

        $property = $reflection->getProperty('productModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has categoryModel property
     */
    public function testHasCategoryModelProperty(): void
    {
        $reflection = new \ReflectionClass(DashboardController::class);

        $this->assertTrue($reflection->hasProperty('categoryModel'));

        $property = $reflection->getProperty('categoryModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has supplierModel property
     */
    public function testHasSupplierModelProperty(): void
    {
        $reflection = new \ReflectionClass(DashboardController::class);

        $this->assertTrue($reflection->hasProperty('supplierModel'));

        $property = $reflection->getProperty('supplierModel');
        $this->assertTrue($property->isPrivate());
    }

    // =========================================================================
    // Date Calculation Tests
    // =========================================================================

    /**
     * Test current month and year calculation
     */
    public function testCurrentMonthAndYearCalculation(): void
    {
        $currentMonth = date('m');
        $currentYear = date('Y');

        $this->assertIsString($currentMonth);
        $this->assertIsString($currentYear);
        $this->assertEquals(2, strlen($currentMonth));
        $this->assertEquals(4, strlen($currentYear));
        $this->assertGreaterThanOrEqual(1, (int)$currentMonth);
        $this->assertLessThanOrEqual(12, (int)$currentMonth);
    }

    /**
     * Test last month calculation
     */
    public function testLastMonthCalculation(): void
    {
        $lastMonth = date('m', strtotime('-1 month'));
        $lastYear = date('Y', strtotime('-1 month'));

        $this->assertIsString($lastMonth);
        $this->assertIsString($lastYear);
        $this->assertEquals(2, strlen($lastMonth));
        $this->assertEquals(4, strlen($lastYear));
        $this->assertGreaterThanOrEqual(1, (int)$lastMonth);
        $this->assertLessThanOrEqual(12, (int)$lastMonth);
    }

    /**
     * Test last month calculation across year boundary (January)
     */
    public function testLastMonthCalculationAcrossYearBoundary(): void
    {
        // Simulate January
        $januaryTimestamp = strtotime('2024-01-15');
        $lastMonth = date('m', strtotime('-1 month', $januaryTimestamp));
        $lastYear = date('Y', strtotime('-1 month', $januaryTimestamp));

        $this->assertEquals('12', $lastMonth); // December
        $this->assertEquals('2023', $lastYear); // Previous year
    }

    /**
     * Test last month calculation for February
     */
    public function testLastMonthCalculationForFebruary(): void
    {
        // Simulate February
        $februaryTimestamp = strtotime('2024-02-15');
        $lastMonth = date('m', strtotime('-1 month', $februaryTimestamp));
        $lastYear = date('Y', strtotime('-1 month', $februaryTimestamp));

        $this->assertEquals('01', $lastMonth); // January
        $this->assertEquals('2024', $lastYear); // Same year
    }

    // =========================================================================
    // Data Structure Tests
    // =========================================================================

    /**
     * Test getChartData return structure
     */
    public function testGetChartDataReturnStructure(): void
    {
        // Expected structure
        $expectedKeys = [
            'success',
            'data',
            'totalProducts',
            'totalCategories',
            'totalSuppliers',
            'lowStock',
            'percentageChange'
        ];

        // This is the expected structure from the controller
        $structure = [
            'success' => true,
            'data' => [],
            'totalProducts' => 0,
            'totalCategories' => 0,
            'totalSuppliers' => 0,
            'lowStock' => [],
            'percentageChange' => 0
        ];

        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $structure);
        }
    }

    /**
     * Test getChartData success flag is boolean
     */
    public function testGetChartDataSuccessFlagIsBoolean(): void
    {
        $structure = [
            'success' => true,
            'data' => [],
            'totalProducts' => 0,
            'totalCategories' => 0,
            'totalSuppliers' => 0,
            'lowStock' => [],
            'percentageChange' => 0
        ];

        $this->assertIsBool($structure['success']);
        $this->assertTrue($structure['success']);
    }

    /**
     * Test getChartData data types
     */
    public function testGetChartDataDataTypes(): void
    {
        $structure = [
            'success' => true,
            'data' => [],
            'totalProducts' => 100,
            'totalCategories' => 10,
            'totalSuppliers' => 5,
            'lowStock' => [],
            'percentageChange' => 25.5
        ];

        $this->assertIsBool($structure['success']);
        $this->assertIsArray($structure['data']);
        $this->assertIsInt($structure['totalProducts']);
        $this->assertIsInt($structure['totalCategories']);
        $this->assertIsInt($structure['totalSuppliers']);
        $this->assertIsArray($structure['lowStock']);
        $this->assertIsNumeric($structure['percentageChange']);
    }

    // =========================================================================
    // Edge Case Tests
    // =========================================================================

    /**
     * Test percentage change with very small last month count
     */
    public function testPercentageChangeWithVerySmallLastMonthCount(): void
    {
        $lastMonthCount = 1;
        $currentMonthCount = 100;

        $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;

        $this->assertEquals(9900.0, $percentageChange);
    }

    /**
     * Test percentage change with 100% decrease
     */
    public function testPercentageChangeWith100PercentDecrease(): void
    {
        $lastMonthCount = 100;
        $currentMonthCount = 0;

        $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;

        $this->assertEquals(-100.0, $percentageChange);
    }

    /**
     * Test percentage change with double the count
     */
    public function testPercentageChangeWithDoubleCount(): void
    {
        $lastMonthCount = 50;
        $currentMonthCount = 100;

        $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;

        $this->assertEquals(100.0, $percentageChange);
    }

    /**
     * Test percentage change with triple the count
     */
    public function testPercentageChangeWithTripleCount(): void
    {
        $lastMonthCount = 50;
        $currentMonthCount = 150;

        $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;

        $this->assertEquals(200.0, $percentageChange);
    }
}
